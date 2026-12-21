<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AiFeature;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\AiGeneration;
use App\Services\Ai\AiContentAssistantService;
use App\Support\ApiPresenter;
use App\Support\ApiResponse;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminAiController extends Controller
{
    public function __construct(private AiContentAssistantService $assistant) {}

    public function generate(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'feature' => ['required', Rule::in(AiFeature::values())],
            'content_type' => ['nullable', Rule::in(['post', 'service', 'page'])],
            'subject' => ['nullable', 'string', 'min:3', 'max:200'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'tone' => ['required', Rule::in(['professional', 'warm', 'playful', 'premium', 'concise'])],
            'audience' => ['nullable', 'string', 'max:200'],
            'keywords' => ['nullable', 'array', 'max:10'],
            'keywords.*' => ['string', 'max:40'],
            'locale' => ['required', Rule::in(['ar', 'en', 'both'])],
            'length' => ['required', Rule::in(['short', 'medium', 'long'])],
            'existing_text' => ['nullable', 'string', 'max:5000'],
            'instructions' => ['nullable', 'string', 'max:300'],
        ]);

        $validator->after(function ($v) use ($request) {
            $feature = (string) $request->input('feature');
            $subject = trim((string) $request->input('subject', ''));
            $existing = trim((string) $request->input('existing_text', ''));

            if ($feature === AiFeature::ImproveText->value) {
                if ($existing === '') {
                    $v->errors()->add('existing_text', 'The existing text is required to improve it.');
                }
            } elseif ($subject === '' && $existing === '') {
                $v->errors()->add('subject', 'The subject is required.');
            }

            $defaultType = match ($feature) {
                AiFeature::ServiceDescription->value => 'service',
                default => 'post',
            };
            $contentType = (string) ($request->input('content_type') ?: $defaultType);

            if ($request->filled('category_id')) {
                if ($contentType === 'page') {
                    $v->errors()->add('category_id', 'Pages cannot have a category.');

                    return;
                }
                $expected = $contentType === 'service' ? 'service' : 'post';
                $category = \App\Models\Category::query()->find((int) $request->input('category_id'));
                if ($category && $category->type !== $expected) {
                    $v->errors()->add('category_id', 'The selected category does not match the content type.');
                }
            }
        });

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $data = $validator->validated();
        $feature = (string) $data['feature'];
        $data['content_type'] = $data['content_type'] ?? match ($feature) {
            AiFeature::ServiceDescription->value => 'service',
            default => 'post',
        };
        $data['branch_id'] = $data['branch_id'] ?? null;
        $data['subject'] = isset($data['subject']) ? trim($data['subject']) : null;
        $data['existing_text'] = isset($data['existing_text']) ? trim($data['existing_text']) : null;
        $data['audience'] = isset($data['audience']) ? trim($data['audience']) : null;
        $data['instructions'] = isset($data['instructions']) ? trim($data['instructions']) : null;
        if ($data['subject'] === '') {
            $data['subject'] = null;
        }
        if ($data['existing_text'] === '') {
            $data['existing_text'] = null;
        }

        $result = $this->assistant->generate($data, $request->user());

        return ApiResponse::success($result, __('api.ai.generated'));
    }

    public function generations(Request $request)
    {
        $filters = $request->validate([
            'feature' => ['nullable', Rule::in(AiFeature::values())],
            'status' => ['nullable', Rule::in(['success', 'failed', 'rejected'])],
            'user_id' => ['nullable', 'integer'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $user = $request->user();
        $isAdmin = $user->isAdmin();

        if (! $isAdmin && ! empty($filters['user_id']) && (int) $filters['user_id'] !== $user->id) {
            throw new ApiException(403, 'FORBIDDEN', __('api.errors.forbidden'));
        }

        if (! empty($filters['date_from']) && ! empty($filters['date_to'])) {
            $from = CarbonImmutable::createFromFormat('Y-m-d', $filters['date_from']);
            $to = CarbonImmutable::createFromFormat('Y-m-d', $filters['date_to']);
            if ($to->lessThan($from)) {
                throw ValidationException::withMessages(['date_to' => ['The end date must be on or after the start date.']]);
            }
        }

        $query = AiGeneration::query()->with('user');

        if (! $isAdmin) {
            $query->where('user_id', $user->id);
        } elseif (! empty($filters['user_id'])) {
            $query->where('user_id', (int) $filters['user_id']);
        }

        if (! empty($filters['feature'])) {
            $query->where('feature', $filters['feature']);
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['date_from'])) {
            $query->where('created_at', '>=', $filters['date_from'].' 00:00:00');
        }
        if (! empty($filters['date_to'])) {
            $query->where('created_at', '<=', $filters['date_to'].' 23:59:59');
        }

        $paginator = $query->orderByDesc('created_at')->orderByDesc('id')
            ->paginate((int) ($filters['per_page'] ?? 15))->withQueryString();
        $items = collect($paginator->items())->map(fn (AiGeneration $g) => ApiPresenter::aiGeneration($g))->values()->all();

        return ApiResponse::paginated($paginator, $items);
    }

    public function generationShow(Request $request, AiGeneration $generation)
    {
        $user = $request->user();

        if (! $user->isAdmin() && (int) $generation->user_id !== $user->id) {
            throw new ApiException(404, 'NOT_FOUND', __('api.errors.not_found'));
        }

        return ApiResponse::success([
            'generation' => ApiPresenter::aiGeneration($generation->load('user'), true),
        ]);
    }
}
