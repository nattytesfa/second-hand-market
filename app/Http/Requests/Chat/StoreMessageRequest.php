<?php

namespace App\Http\Requests\Chat;

use App\Models\Conversation;
use Illuminate\Foundation\Http\FormRequest;

class StoreMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        $conversation = $this->route('conversation');

        if (! $conversation instanceof Conversation) {
            return false;
        }

        return $this->user()?->can('sendMessage', $conversation) ?? false;
    }

    /**
     * Messages are stored as plain text. Tags, CR characters and invisible
     * control characters are removed before validation so the stored body is
     * exactly what the recipient sees.
     */
    protected function prepareForValidation(): void
    {
        $body = $this->input('body');

        if (! is_string($body)) {
            return;
        }

        $body = strip_tags($body);
        $body = str_replace(["\r\n", "\r"], "\n", $body);
        $body = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $body);

        $this->merge(['body' => trim($body)]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $max = (int) config('chat.message_max', 2000);

        return [
            'body' => ['required', 'string', 'max:'.$max],

            // Privileged fields must never be accepted from the browser.
            'sender_id' => ['prohibited'],
            'conversation_id' => ['prohibited'],
            'read_at' => ['prohibited'],
            'id' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'body.required' => __('chat.validation.body_required'),
            'body.max' => __('chat.validation.body_max', [
                'max' => (int) config('chat.message_max', 2000),
            ]),
            'sender_id.prohibited' => __('chat.validation.sender_prohibited'),
            'conversation_id.prohibited' => __('chat.validation.conversation_prohibited'),
            'read_at.prohibited' => __('chat.validation.read_status_prohibited'),
        ];
    }
}
