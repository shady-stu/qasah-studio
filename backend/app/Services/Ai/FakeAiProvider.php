<?php

namespace App\Services\Ai;

use App\Enums\AiFeature;

/**
 * Deterministic offline provider used for local demos and automated tests.
 * It follows the exact same contract as the real Gemini/OpenAI providers.
 */
class FakeAiProvider implements AiProviderInterface
{
    /** @param array<string, mixed> $input */
    public function generate(array $input): array
    {
        $feature = (string) $input['feature'];
        $locale = (string) ($input['locale'] ?? 'ar');
        $locales = $locale === 'both' ? ['ar', 'en'] : [$locale];

        $variants = [];
        foreach ($locales as $loc) {
            $variants[] = $this->variant($feature, $loc, $input);
        }

        $promptTokens = max(1, (int) ceil(mb_strlen(json_encode($input, JSON_UNESCAPED_UNICODE)) / 4));
        $completionTokens = max(1, (int) ceil(mb_strlen(json_encode($variants, JSON_UNESCAPED_UNICODE)) / 4));

        return [
            'variants' => $variants,
            'prompt_tokens' => $promptTokens,
            'completion_tokens' => $completionTokens,
            'model' => (string) (config('qasah.ai.model') ?: 'fake-qasah-v1'),
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function variant(string $feature, string $loc, array $input): array
    {
        $isAr = $loc === 'ar';
        $subject = trim((string) ($input['subject'] ?? ''));
        if ($subject === '') {
            $existing = trim((string) ($input['existing_text'] ?? ''));
            $subject = $existing !== '' ? mb_substr(preg_replace('/\s+/u', ' ', strip_tags($existing)), 0, 60) : ($isAr ? 'قصّة ستوديو' : 'Qasah Studio');
        }
        $subject = mb_substr($subject, 0, 80);

        $tone = (string) ($input['tone'] ?? 'professional');
        $length = (string) ($input['length'] ?? 'medium');
        $audience = trim((string) ($input['audience'] ?? ''));
        if ($audience === '') {
            $audience = $isAr ? 'زوار قصّة ستوديو في رام الله ونابلس' : 'Qasah Studio guests in Ramallah and Nablus';
        }
        $instructions = trim((string) ($input['instructions'] ?? ''));
        $contentType = (string) ($input['content_type'] ?? 'post');
        $existing = trim((string) ($input['existing_text'] ?? ''));

        $keywords = $this->keywords($input, $loc, $subject, $isAr);

        $variant = [
            'locale' => $loc,
            'summary' => null,
            'meta_title' => null,
            'meta_description' => null,
            'body' => null,
            'suggested_keywords' => null,
        ];

        $hasAll = in_array($feature, [AiFeature::ServiceDescription->value, AiFeature::ArticleDraft->value], true);

        if ($hasAll || $feature === AiFeature::Summary->value) {
            $variant['summary'] = $this->summary($subject, $isAr, $feature, $tone, $audience, $contentType);
            $variant['suggested_keywords'] = $keywords;
        }

        if ($hasAll || $feature === AiFeature::SeoMetadata->value) {
            $variant['meta_title'] = $this->metaTitle($subject, $isAr, $contentType);
            $variant['meta_description'] = $this->metaDescription($subject, $isAr, $contentType);
            $variant['suggested_keywords'] = $keywords;
        }

        if ($hasAll) {
            $variant['body'] = $feature === AiFeature::ServiceDescription->value
                ? $this->serviceBody($subject, $isAr, $tone, $length, $audience, $instructions, $contentType)
                : $this->articleBody($subject, $isAr, $tone, $length, $audience, $instructions);
        }

        if ($feature === AiFeature::ImproveText->value) {
            $original = $existing !== '' ? $existing : $subject;
            $variant['summary'] = $this->improvedSummary($original, $isAr);
            $variant['body'] = $this->improvedBody($original, $subject, $isAr, $tone, $instructions);
        }

        return $variant;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return list<string>
     */
    private function keywords(array $input, string $loc, string $subject, bool $isAr): array
    {
        $raw = $input['keywords'] ?? [];
        $list = [];
        if (is_array($raw)) {
            foreach ($raw as $kw) {
                if (is_string($kw) || is_numeric($kw)) {
                    $kw = trim((string) $kw);
                    if ($kw !== '') {
                        $list[] = mb_substr($kw, 0, 40);
                    }
                }
            }
        }

        if ($list === []) {
            $list = $isAr
                ? [$subject, 'قصّة ستوديو', 'رام الله', 'نابلس']
                : [$subject, 'Qasah Studio', 'Ramallah', 'Nablus'];
        } elseif ($isAr) {
            $list[] = 'قصّة ستوديو';
            $list[] = 'رام الله ونابلس';
        } else {
            $list[] = 'Qasah Studio';
            $list[] = 'Ramallah & Nablus';
        }

        $out = [];
        foreach ($list as $kw) {
            $kw = mb_substr(trim($kw), 0, 40);
            if ($kw !== '' && ! in_array($kw, $out, true)) {
                $out[] = $kw;
            }
            if (count($out) >= 10) {
                break;
            }
        }

        return $out;
    }

    private function summary(string $subject, bool $isAr, string $feature, string $tone, string $audience, string $contentType): string
    {
        if ($isAr) {
            if ($feature === AiFeature::ServiceDescription->value) {
                $label = $contentType === 'package' ? 'باقة' : 'خدمة';
                $toneLine = match ($tone) {
                    'premium' => 'بتجربة مدروسة وتفاصيل نظيفة',
                    'warm' => 'بأسلوب مريح واهتمام حقيقي بالتفاصيل',
                    'playful' => 'بلمسة خفيفة وممتعة',
                    'concise' => 'بخطوات واضحة وسريعة',
                    default => 'بعناية احترافية من البداية للنهاية',
                };

                return mb_substr("{$label} «{$subject}» من قصّة ستوديو {$toneLine}، تناسب {$audience}. احجز موعدك في رام الله أو نابلس واستمتع بوقت مخصص لك.", 0, 600);
            }

            $toneLine = match ($tone) {
                'premium' => 'بأسلوب راقٍ ومختصر',
                'warm' => 'بلغة قريبة وعملية',
                'playful' => 'بأسلوب خفيف يقرّبه للجميع',
                'concise' => 'بنقاط واضحة ومباشرة',
                default => 'بنصائح عملية سهلة التطبيق',
            };

            return mb_substr("دليل «{$subject}» من قصّة ستوديو: أفكار {$toneLine} تساعد {$audience} على العناية بمظهرهم واختيار الخطوة التالية بثقة، مع نصائح من فريق الحلاقة في رام الله ونابلس.", 0, 600);
        }

        if ($feature === AiFeature::ServiceDescription->value) {
            $label = $contentType === 'package' ? 'package' : 'service';
            $toneLine = match ($tone) {
                'premium' => 'with a considered, polished experience',
                'warm' => 'with a relaxed, attentive approach',
                'playful' => 'with a fresh, easygoing touch',
                'concise' => 'in clear, efficient steps',
                default => 'with professional care from start to finish',
            };

            return mb_substr("The {$subject} {$label} at Qasah Studio comes {$toneLine}. Made for {$audience}, it is easy to book in Ramallah or Nablus and enjoy time that is all about you.", 0, 600);
        }

        $toneLine = match ($tone) {
            'premium' => 'in a refined, concise style',
            'warm' => 'in friendly, practical language',
            'playful' => 'with a light, approachable voice',
            'concise' => 'in clear, direct points',
            default => 'with practical tips that are easy to follow',
        };

        return mb_substr("The {$subject} guide from Qasah Studio: {$toneLine} to help {$audience} look after their look with confidence, with notes from our barbers in Ramallah and Nablus.", 0, 600);
    }

    private function metaTitle(string $subject, bool $isAr, string $contentType): string
    {
        $suffix = $isAr ? ' | قصّة ستوديو' : ' | Qasah Studio';
        $service = $contentType === 'service' ? ($isAr ? ' في رام الله ونابلس' : ' in Ramallah & Nablus') : '';

        if (mb_strlen($subject.$service.$suffix) <= 60) {
            return $subject.$service.$suffix;
        }

        $budget = 60 - mb_strlen($suffix);
        if ($budget < 8) {
            return mb_substr($subject, 0, 60);
        }

        return rtrim(mb_substr($subject, 0, $budget)).$suffix;
    }

    private function metaDescription(string $subject, bool $isAr, string $contentType): string
    {
        $text = $isAr
            ? "{$subject}: دليل ونصائح عملية من قصّة ستوديو في رام الله ونابلس. اكتشف التفاصيل واحجز موعدك بسهولة."
            : "{$subject}: practical tips and details from Qasah Studio in Ramallah and Nablus. Explore the essentials and book your appointment easily.";

        if (mb_strlen($text) > 160) {
            $text = mb_substr($text, 0, 159).'…';
        }

        return $text;
    }

    private function serviceBody(string $subject, bool $isAr, string $tone, string $length, string $audience, string $instructions, string $contentType): string
    {
        $isPackage = $contentType === 'package';
        $extraBullets = $length === 'short' ? 0 : ($length === 'long' ? 2 : 1);

        if ($isAr) {
            $stepIntro = match ($tone) {
                'premium' => 'تجربة هادئة تبدأ بسؤال عن تفضيلاتك وتنتهي بإطلالة مدروسة التفاصيل.',
                'warm' => 'نستقبلك بترحيب ونأخذ وقتنا في فهم ما يناسبك تماماً.',
                'playful' => 'جلسة خفيفة ومريحة، مع لمسات ذكية تجعل النتيجة مميزة.',
                'concise' => 'خطوات واضحة وسريعة تمنحك نتيجة مرتبة دون انتظار طويل.',
                default => 'عناية احترافية تبدأ بالاستماع لتفضيلاتك وتنتهي بلمسة نهائية متقنة.',
            };
            $bullets = $isPackage
                ? ['استشارة قصيرة قبل البدء لتحديد الأسلوب المناسب', 'تنفيذ خطوات الباقة بالترتيب وبأدوات معقّمة', 'لمسة نهائية وتصفيف خفيف يبرز النتيجة']
                : ['استشارة سريعة وتحديد الطول والأسلوب المطلوب', 'تنفيذ الخدمة بأدوات نظيفة ومعقّمة', 'لمسة نهائية وتصفيف يبرز تفاصيل القصّة أو اللحية'];
            if ($extraBullets >= 1) {
                $bullets[] = 'نصائح مختصرة للعناية المنزلية بعد الزيارة';
            }
            if ($extraBullets >= 2) {
                $bullets[] = 'وقت إضافي للاهتمام بأدق التفاصيل حسب رغبتك';
            }

            $lines = [];
            $lines[] = "## {$subject}";
            $lines[] = '';
            $lines[] = $stepIntro;
            $lines[] = '';
            $lines[] = '### ماذا تتضمن؟';
            foreach ($bullets as $bullet) {
                $lines[] = "- {$bullet}";
            }
            $lines[] = '';
            $lines[] = '### لمن تناسب؟';
            $lines[] = "تناسب هذه الخدمة {$audience}، ويمكن لفريقنا اقتراح التعديلات المناسبة حسب شكل الشعر وتفضيلاتك.";
            if ($length === 'long') {
                $lines[] = '';
                $lines[] = '### قبل موعدك';
                $lines[] = 'احضر قبل الموعد بدقائق، وأخبر الحلّاق بأي تفاصيل تهمّك — من الطول المفضّل إلى طريقة التصفيف اليومية — وسنحرص على أن تخرج بالنتيجة التي تبحث عنها.';
            }
            if ($instructions !== '') {
                $lines[] = '';
                $lines[] = '### ملاحظات إضافية';
                $lines[] = $instructions;
            }
            $lines[] = '';
            $lines[] = '### احجز موعدك';
            $lines[] = 'احجز موعدك إلكترونياً في أقرب فرع في رام الله أو نابلس، وسيتواصل معك الفريق لتأكيد الموعد. الدفع نقداً في الفرع بالشيكل (₪).';

            return mb_substr(implode("\n", $lines), 0, 12000);
        }

        $stepIntro = match ($tone) {
            'premium' => 'A calm, considered experience that starts by listening to what you want and ends with a polished finish.',
            'warm' => 'A welcoming session where we take the time to understand the look that suits you best.',
            'playful' => 'A relaxed chair, easy conversation, and smart touches that make the result stand out.',
            'concise' => 'Clear, efficient steps that get you a sharp result without a long wait.',
            default => 'Professional care that starts with your preferences and ends with a precise finishing touch.',
        };
        $bullets = $isPackage
            ? ['A short consultation to agree on the style and steps', 'The full package carried out in order with sanitised tools', 'A final touch and light styling to finish the look']
            : ['A quick consultation to agree on length and style', 'The service performed with clean, sanitised tools', 'A finishing touch and styling to sharpen the result'];
        if ($extraBullets >= 1) {
            $bullets[] = 'Simple at-home care tips to keep the look fresh';
        }
        if ($extraBullets >= 2) {
            $bullets[] = 'Extra time for the finer details you care about';
        }

        $lines = [];
        $lines[] = "## {$subject}";
        $lines[] = '';
        $lines[] = $stepIntro;
        $lines[] = '';
        $lines[] = '### What is included?';
        foreach ($bullets as $bullet) {
            $lines[] = "- {$bullet}";
        }
        $lines[] = '';
        $lines[] = '### Who is it for?';
        $lines[] = "This service is made for {$audience}. Our barber can adapt the details to your hair type and personal style.";
        if ($length === 'long') {
            $lines[] = '';
            $lines[] = '### Before your visit';
            $lines[] = 'Arrive a few minutes early and tell your barber what matters to you, from preferred length to how you style your hair day to day. We will make sure you leave with the look you came for.';
        }
        if ($instructions !== '') {
            $lines[] = '';
            $lines[] = '### Additional notes';
            $lines[] = $instructions;
        }
        $lines[] = '';
        $lines[] = '### Book your chair';
        $lines[] = 'Book online at your nearest branch in Ramallah or Nablus and our team will contact you to confirm. Payment is cash at the branch in Israeli New Shekels (₪).';

        return mb_substr(implode("\n", $lines), 0, 12000);
    }

    private function articleBody(string $subject, bool $isAr, string $tone, string $length, string $audience, string $instructions): string
    {
        $count = $length === 'short' ? 2 : ($length === 'long' ? 4 : 3);

        if ($isAr) {
            $opening = match ($tone) {
                'premium' => 'العناية بالمظهر ليست رفاهية عابرة، بل عادة صغيرة تصنع حضوراً واثقاً كل يوم.',
                'warm' => 'كل تفصيلة صغيرة في مظهرك تستحق الاهتمام، ولهذا جمعنا لك هذا الدليل البسيط.',
                'playful' => 'لا تحتاج روتيناً معقداً لتظهر بأفضل شكل — فقط خطوات ذكية تلتزم بها.',
                'concise' => 'إليك الخلاصة العملية حول الموضوع دون إطالة.',
                default => 'العناية المنتظمة بالمظهر تبدأ بخطوات واضحة يمكن تطبيقها بسهولة في روتينك اليومي.',
            };
            $steps = [
                "ابدأ بتحديد ما تريد الوصول إليه من «{$subject}» واختر الوقت المناسب للعناية به أسبوعياً.",
                'استخدم منتجات مناسبة لنوع شعرك ولحيتك، واغسلها بالماء الفاتر بدلاً من الساخن.',
                'خصّص دقائق قليلة للترطيب والتمشيط اليومي للحفاظ على مظهر مرتب وحيوي.',
                'احجز زيارة متابعة لدى الحلّاق كل ثلاثة إلى أربعة أسابيع للحفاظ على التحديد.',
            ];
            $lines = [];
            $lines[] = "## {$subject}";
            $lines[] = '';
            $lines[] = $opening;
            $lines[] = '';
            $lines[] = "يهتم {$audience} بهذا الموضوع لأنه يجمع بين العناية اليومية واللمسة الاحترافية. الحقيقة أن الفرق يظهر عندما تصبح الخطوات الصغيرة عادة ثابتة.";
            $lines[] = '';
            $lines[] = '## خطوات عملية';
            for ($i = 0; $i < $count; $i++) {
                $lines[] = ($i + 1).'. '.$steps[$i];
            }
            $lines[] = '';
            $lines[] = '## نصيحة من قصّة ستوديو';
            $lines[] = 'لا تنسَ أن أفضل نتيجة تأتي من الانتظام. تحدّث مع حلّاقك عن روتينك اليومي واطلب نصيحة مخصصة تناسب طبيعة شعرك. وإذا كنت في رام الله أو نابلس، يسعد فريق قصّة ستوديو باستقبالك في الفرع الأقرب لك.';
            if ($length === 'long') {
                $lines[] = '';
                $lines[] = '## أسئلة شائعة';
                $lines[] = "**كم مرة أكرر الخطوات؟**\nمرتان إلى ثلاث مرات أسبوعياً تكفي في البداية، ويمكن تعديلها حسب استجابة شعرك.";
                $lines[] = "**هل أحتاج منتجات خاصة؟**\nابدأ بمنتجين بسيطين ومناسبين لنوع شعرك، وأضف غيرهما تدريجياً عند الحاجة.";
            }
            if ($instructions !== '') {
                $lines[] = '';
                $lines[] = '## ملاحظة';
                $lines[] = $instructions;
            }

            return mb_substr(implode("\n", $lines), 0, 12000);
        }

        $opening = match ($tone) {
            'premium' => 'Looking sharp is less about one big change and more about small habits done consistently well.',
            'warm' => 'The little details in your look deserve attention, so we put together this simple guide.',
            'playful' => 'You do not need a complicated routine to look your best — just a few smart steps you can stick to.',
            'concise' => 'Here is the practical short version, without the filler.',
            default => 'Consistent grooming starts with clear steps that are easy to fit into your daily routine.',
        };
        $steps = [
            "Start by deciding what you want to achieve with \"{$subject}\" and set a realistic weekly routine.",
            'Use products suited to your hair and beard type, and rinse with lukewarm water rather than hot.',
            'Spend a few minutes on daily hydration and combing to keep your look neat and healthy.',
            'Book a follow-up with your barber every three to four weeks to keep the shape sharp.',
        ];
        $lines = [];
        $lines[] = "## {$subject}";
        $lines[] = '';
        $lines[] = $opening;
        $lines[] = '';
        $lines[] = "This matters to {$audience} because it blends daily care with a professional finishing touch. The difference shows once the small steps become a steady habit.";
        $lines[] = '';
        $lines[] = '## Practical steps';
        for ($i = 0; $i < $count; $i++) {
            $lines[] = ($i + 1).'. '.$steps[$i];
        }
        $lines[] = '';
        $lines[] = '## A note from Qasah Studio';
        $lines[] = 'The best results come from consistency. Talk to your barber about your daily routine and ask for advice matched to your hair. If you are in Ramallah or Nablus, the Qasah Studio team will be glad to welcome you at the branch nearest to you.';
        if ($length === 'long') {
            $lines[] = '';
            $lines[] = '## Frequently asked questions';
            $lines[] = "**How often should I repeat these steps?**\nTwo to three times a week is a good start and can be adjusted to how your hair responds.";
            $lines[] = "**Do I need special products?**\nStart with two simple products suited to your hair type and add more gradually if needed.";
        }
        if ($instructions !== '') {
            $lines[] = '';
            $lines[] = '## Note';
            $lines[] = $instructions;
        }

        return mb_substr(implode("\n", $lines), 0, 12000);
    }

    private function improvedSummary(string $original, bool $isAr): string
    {
        $clean = trim(preg_replace('/\s+/u', ' ', strip_tags($original)));
        $short = mb_substr($clean, 0, 200);

        return $isAr
            ? "نص محسّن يرتّب الأفكار ويوضح الرسالة الأساسية: {$short}".(mb_strlen($clean) > 200 ? '…' : '')
            : "A clearer, better-structured version of the original text: {$short}".(mb_strlen($clean) > 200 ? '…' : '');
    }

    private function improvedBody(string $original, string $subject, bool $isAr, string $tone, string $instructions): string
    {
        $clean = trim(str_replace(["\r\n", "\r"], "\n", strip_tags($original)));
        $toneLine = $isAr
            ? match ($tone) {
                'premium' => 'بصياغة أكثر أناقة وإيجازاً',
                'warm' => 'بأسلوب أقرب وأكثر ودّاً',
                'playful' => 'بإيقاع أخف وأكثر حيوية',
                'concise' => 'بجمل أقصر وأوضح',
                default => 'بصياغة أوضح وأكثر تنظيماً',
            }
            : match ($tone) {
                'premium' => 'with a more polished, refined voice',
                'warm' => 'in a friendlier, more personal tone',
                'playful' => 'with a lighter, livelier rhythm',
                'concise' => 'with shorter, clearer sentences',
                default => 'with clearer structure and flow',
            };

        $lines = [];
        $lines[] = '## '.mb_substr($subject !== '' ? $subject : ($isAr ? 'نص محسّن' : 'Improved text'), 0, 80);
        $lines[] = '';
        $lines[] = $isAr ? "أعدنا ترتيب النص {$toneLine} مع الحفاظ على المعنى الأساسي." : "We reworked the text {$toneLine} while keeping the original meaning.";
        $lines[] = '';
        $paragraphs = preg_split('/\n{2,}/u', $clean) ?: [];
        foreach ($paragraphs as $paragraph) {
            $paragraph = trim($paragraph);
            if ($paragraph === '') {
                continue;
            }
            if (preg_match('/^#{1,6}\s/m', $paragraph)) {
                $paragraph = preg_replace('/^#{1,6}\s+/m', '### ', $paragraph);
                $lines[] = $paragraph;
            } else {
                $sentences = preg_split('/(?<=[.!؟?])\s+/u', preg_replace('/\s+/u', ' ', $paragraph));
                if (is_array($sentences) && count($sentences) > 1) {
                    foreach ($sentences as $sentence) {
                        $lines[] = '- '.trim($sentence);
                    }
                } else {
                    $lines[] = preg_replace('/\s+/u', ' ', $paragraph);
                }
            }
            $lines[] = '';
        }
        if ($instructions !== '') {
            $lines[] = '---';
            $lines[] = ($isAr ? 'ملاحظة: ' : 'Note: ').$instructions;
        }

        return mb_substr(trim(implode("\n", $lines)), 0, 12000);
    }
}
