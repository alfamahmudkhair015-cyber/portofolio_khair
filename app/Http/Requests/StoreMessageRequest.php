<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Validasi pengiriman pesan kontak (POST /api/portfolio/messages).
 * Memisahkan aturan validasi dari controller (Single Responsibility).
 */
class StoreMessageRequest extends FormRequest
{
    /** Endpoint publik: siapa saja boleh mengirim pesan. */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // 'dns' memeriksa apakah domain email punya DNS record aktif (anti email fiktif).
        // Dilewati saat testing karena sandbox/CI sering tidak punya akses DNS.
        $email = app()->environment('testing') ? 'email:rfc' : 'email:rfc,dns';

        return [
            'sender_name' => ['required', 'string', 'min:3', 'max:100'],
            'sender_email' => ['required', $email, 'max:255'],
            'subject' => ['required', 'string', 'min:3', 'max:150'],
            'body' => ['required', 'string', 'min:10', 'max:2000'],
        ];
    }

    /** Pesan kesalahan berbahasa Indonesia yang ramah pengguna. */
    public function messages(): array
    {
        return [
            'sender_name.required' => 'Nama pengirim wajib diisi.',
            'sender_name.min' => 'Nama pengirim minimal terdiri dari :min karakter.',
            'sender_name.max' => 'Nama pengirim maksimal :max karakter.',
            'sender_email.required' => 'Alamat email pengirim wajib diisi.',
            'sender_email.email' => 'Format alamat email tidak valid.',
            'subject.required' => 'Subjek pesan wajib diisi.',
            'subject.min' => 'Subjek pesan minimal terdiri dari :min karakter.',
            'body.required' => 'Isi pesan wajib diisi.',
            'body.min' => 'Isi pesan terlalu pendek, minimal :min karakter agar maksud pesan jelas.',
            'body.max' => 'Isi pesan melebihi batas maksimal (:max karakter).',
        ];
    }

    /**
     * Respons gagal validasi SELALU berupa JSON 422,
     * walaupun klien lupa mengirim header "Accept: application/json".
     */
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'status' => 'error',
            'message' => 'Validasi data gagal. Silakan periksa kembali form isian Anda.',
            'errors' => $validator->errors(),
        ], 422));
    }
}
