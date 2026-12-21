<?php

namespace App\Services\Ai;

interface AiProviderInterface
{
    /**
     * Generate structured content suggestions. Never persists anything.
     *
     * @param  array<string, mixed>  $input
     * @return array{variants: array<int, array<string, mixed>>, prompt_tokens: ?int, completion_tokens: ?int, model: string}
     *
     * @throws \App\Exceptions\AiProviderException
     */
    public function generate(array $input): array;
}
