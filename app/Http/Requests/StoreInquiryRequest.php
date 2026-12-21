<?php

namespace App\Http\Requests;

use App\Support\InquiryDebug;
use App\Support\RuntimeInfo;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInquiryRequest extends FormRequest
{
    public const OTHER = 'drugo';

    /**
     * Honeypot field. Deliberately NOT named like an autofillable field (company, website, url,
     * name, email, phone ...): browsers fill those even when hidden and a real visitor would be
     * silently dropped as spam.
     */
    public const HONEYPOT = 'hp_note';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        InquiryDebug::start();
        InquiryDebug::log('inquiry_received', [
            'photos' => count($this->file('photos', [])),
            'runtime' => config('inquiries.debug') ? RuntimeInfo::snapshot() : null,
        ]);
    }

    protected function passedValidation(): void
    {
        InquiryDebug::log('inquiry_validation_passed');
    }

    protected function failedValidation(Validator $validator): void
    {
        InquiryDebug::log('inquiry_validation_failed', ['fields' => array_keys($validator->errors()->messages())]);

        parent::failedValidation($validator);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $photos = config('inquiries.photos');

        return [
            'submission_token' => ['required', 'uuid'],
            'name' => ['nullable', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9][0-9\s\-().\/]{5,28}$/', function ($attr, $value, $fail) {
                $digits = strlen(preg_replace('/\D/', '', (string) $value));
                if ($digits < 7 || $digits > 15) {
                    $fail('Моля, въведете валиден телефонен номер.');
                }
            }],
            'location' => ['nullable', 'string', 'max:100'],
            'service' => ['required', 'string', Rule::in([...array_keys(config('site.services')), self::OTHER])],
            'urgency' => ['nullable', Rule::in(['yes', 'no', 'unknown'])],
            'message' => ['nullable', 'string', 'max:2000'],
            'consent' => ['accepted'],
            'source_page' => ['nullable', 'string', 'max:120'],
            'photos' => ['nullable', 'array', 'max:'.$photos['max_files']],
            'photos.*' => [
                'file',
                'image',
                'mimes:'.implode(',', $photos['mimes']),
                'max:'.$photos['max_kb'],
                Rule::dimensions()
                    ->minWidth($photos['min_dimension'])->minHeight($photos['min_dimension'])
                    ->maxWidth($photos['max_dimension'])->maxHeight($photos['max_dimension']),
            ],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'phone.required' => 'Моля, въведете телефон за връзка.',
            'phone.regex' => 'Моля, въведете валиден телефонен номер.',
            'service.required' => 'Моля, изберете услуга.',
            'service.in' => 'Моля, изберете услуга от списъка.',
            'consent.accepted' => 'Необходимо е съгласие за обработка на данните, за да се свържем с вас.',
            'photos.max' => 'Можете да качите до :max снимки.',
            'photos.*.image' => 'Файловете трябва да са снимки (JPG, PNG или WebP).',
            'photos.*.mimes' => 'Позволени са само JPG, PNG и WebP снимки.',
            'photos.*.max' => 'Всяка снимка трябва да е до 5 MB.',
            'photos.*.uploaded' => 'Снимката не можа да се качи – вероятно е твърде голяма (до 5 MB).',
            'photos.*.dimensions' => 'Размерите на снимката не са допустими.',
            'submission_token.*' => 'Формата е невалидна. Презаредете страницата и опитайте отново.',
        ];
    }

    /** Sanitised originating path (no query, no host); null if not a plain site path. */
    public function sourcePage(): ?string
    {
        $value = (string) $this->input('source_page', '');
        if (! str_starts_with($value, '/') || str_starts_with($value, '//')) {
            return null; // only site-relative paths
        }
        $path = parse_url($value, PHP_URL_PATH) ?: '';

        return preg_match('#^/[A-Za-z0-9/_\-]{0,100}$#', $path) ? $path : null;
    }
}
