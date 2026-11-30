<?php

namespace App\Domains\Estagiarios\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AtualizarEstagiarioRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Sanitiza o CPF antes da validação.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('cpf')) {
            $this->merge([
                'cpf' => preg_replace('/\D/', '', (string) $this->input('cpf')),
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
        'data' => 'required|date',
        'entrada' => 'nullable',
        'saida' => 'nullable',
        'cpf' => 'required|digits:11|unique:estagiarios,cpf,' . $this->route('id'), 
        'nome' => 'required',
        'setor' => 'required',
        'motivo' => 'nullable|string',
        'observacao' => 'nullable|string'
    ];
    }
}
