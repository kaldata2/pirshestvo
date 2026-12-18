<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Изкуствен интелект, както в eMenu: текстовете (превод, описание, алергени) са с Claude (Anthropic),
 * а редакцията на снимки е с модел за изображения на OpenAI - Claude не редактира снимки.
 * Ключовете са в Настройки > Изкуствен интелект.
 */
class Ai
{
    public static function hasText(): bool
    {
        return (bool) Setting::secret('ai.anthropic_key');
    }

    public static function hasImages(): bool
    {
        return (bool) Setting::secret('ai.openai_key');
    }

    public static function ask(string $prompt, int $maxTokens = 4000): string
    {
        $key = Setting::secret('ai.anthropic_key') ?: throw new RuntimeException('Няма ключ за Claude в Настройки > Изкуствен интелект.');
        $r = Http::timeout(120)->connectTimeout(10)->acceptJson()
            ->withHeaders(['x-api-key' => $key, 'anthropic-version' => '2023-06-01'])
            ->post('https://api.anthropic.com/v1/messages', [
                'model' => (string) setting('ai.anthropic_model', 'claude-sonnet-5-5'), 'max_tokens' => $maxTokens,
                'messages' => [['role' => 'user', 'content' => [['type' => 'text', 'text' => $prompt]]]],
            ]);
        self::check($r, 'Claude');

        return collect($r->json('content', []))->where('type', 'text')->pluck('text')->implode('');
    }

    /** Снимка + указание -> нова снимка (байтове). */
    public static function editImage(string $prompt, string $bytes, string $mime): string
    {
        $key = Setting::secret('ai.openai_key') ?: throw new RuntimeException('Няма ключ за OpenAI в Настройки > Изкуствен интелект.');
        $model = (string) setting('ai.image_model', 'gpt-image-2');
        // input_fidelity=high пази храната максимално същата; ако моделът не го познава - опитва без него.
        foreach ([['quality' => 'high', 'output_format' => 'jpeg', 'input_fidelity' => 'high'], ['quality' => 'high', 'output_format' => 'jpeg'], []] as $extra) {
            $r = Http::timeout(240)->connectTimeout(10)->acceptJson()->withToken($key)
                ->attach('image[]', $bytes, 'photo.'.($mime === 'image/png' ? 'png' : 'jpg'), ['Content-Type' => $mime])
                ->post('https://api.openai.com/v1/images/edits', ['model' => $model, 'prompt' => $prompt, 'n' => '1', ...$extra]);
            if (! ($r->status() === 400 && $extra && str_contains(strtolower((string) $r->json('error.message')), 'parameter'))) {
                break;
            }
        }
        self::check($r, 'OpenAI');
        $out = ($b64 = $r->json('data.0.b64_json')) ? base64_decode($b64, true) : false;
        if (! $out || ! @imagecreatefromstring($out)) {
            throw new RuntimeException('OpenAI не върна снимка.');
        }

        return $out;
    }

    private static function check($r, string $who): void
    {
        if ($r->failed()) {
            // Без ключ и тяло на заявката в грешката - само съобщението на доставчика.
            $msg = $r->json('error.message') ?? $r->json('message') ?? 'HTTP '.$r->status();
            throw new RuntimeException($who.': '.mb_substr((string) $msg, 0, 300));
        }
    }

    /** Изважда JSON от отговор, който може да е в ```json ... ``` блок. */
    public static function json(string $text): ?array
    {
        if (preg_match('/```(?:json)?\s*(.+?)```/s', $text, $m)) {
            $text = $m[1];
        }
        $start = strpos($text, '{');
        $end = strrpos($text, '}');
        $data = $start !== false && $end !== false ? json_decode(substr($text, $start, $end - $start + 1), true) : null;

        return is_array($data) ? $data : null;
    }
}
