<?php

namespace App\Http\Requests\Courses;

use App\Services\TnaKompetensiService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('course edit');
    }

    protected function prepareForValidation(): void
    {
        if ($this->id_number === '') {
            $this->merge(['id_number' => null]);
        }

        $this->merge([
            'ends_at_enabled' => $this->boolean('ends_at_enabled'),
            'is_forum_open' => $this->boolean('is_forum_open'),
            'is_published' => $this->boolean('is_published'),
            'is_paid' => $this->boolean('is_paid'),
            // "150.000" / "Rp 150.000" -> 150000
            'price' => $this->filled('price') ? (int) preg_replace('/\D+/', '', (string) $this->input('price')) : null,
            'remove_thumbnail' => $this->boolean('remove_thumbnail'),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:255'],
            'instansi' => ['required', 'in:Internal,Eksternal'],
            'kategori' => ['required', 'string', 'max:120', 'exists:learning_categories,name'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string', 'max:255', Rule::in($this->allowedTags())],
            'id_number' => ['nullable', 'string', 'max:100'],
            'thumbnail_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:2048'],
            'remove_thumbnail' => ['sometimes', 'boolean'],
            'deskripsi' => ['nullable', 'string'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'ends_at_enabled' => ['sometimes', 'boolean'],
            'is_forum_open' => ['sometimes', 'boolean'],
            'is_published' => ['sometimes', 'boolean'],
            'is_paid' => ['sometimes', 'boolean'],
            'price' => ['exclude_unless:is_paid,true', 'required', 'integer', 'min:1000', 'max:100000000'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'judul' => __('Nama kursus'),
            'instansi' => __('Instansi'),
            'kategori' => __('Kategori'),
            'tags' => __('Tag kompetensi'),
            'tags.*' => __('Tag kompetensi'),
            'id_number' => __('Nomor ID kursus'),
            'starts_at' => __('Tanggal mulai'),
            'ends_at' => __('Tanggal selesai'),
            'is_forum_open' => __('Buka forum'),
            'price' => __('Harga kursus'),
            'deskripsi' => __('Ringkasan kursus'),
            'thumbnail_file' => __('Thumbnail'),
        ];
    }

    /**
     * Tag yang boleh dipilih: nama kompetensi dari Aplikasi TNA, ditambah tag yang
     * sudah tersimpan di kursus ini (jika nama kompetensinya berubah di TNA).
     *
     * @return array<int, string>
     */
    private function allowedTags(): array
    {
        return collect(app(TnaKompetensiService::class)->names())
            ->merge($this->route('course')?->tags()->pluck('name') ?? [])
            ->unique()
            ->values()
            ->all();
    }
}
