<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

abstract class Controller
{
    protected function validationForInsertAndUpdate(array $data, ?int $id = null): array
    {
        $rules = [
            'full_name' => ['required', 'string', 'regex:/^\p{L}+(?: \p{L}+)*$/u', 'min:2', 'max:100'],
        ];

        if (request()->routeIs('customers.*')) {
            $rules['email'] = [
                'required',
                'email:rfc,filter',
                'max:100',
                Rule::unique('customers', 'email')->ignore($id),
            ];
            $rules['phone'] = [
                'bail',
                'required',
                'string',
                'digits:10',
                'starts_with:0',
                Rule::unique('customers', 'phone')->ignore($id),
            ];
        } elseif (request()->routeIs('products.*')) {
            $rules = [
                'name' => ['required', 'string', 'min:2', 'max:100'],
                'price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
                'stock_quantity' => ['required', 'integer', 'min:0', 'max:2147483647'],
                'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:2048'],
            ];
        } else {
            $rules['profile'] = [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png',
                'extensions:jpg,jpeg,png',
                'max:2048',
            ];
            $rules['username'] = [
                'required',
                'string',
                'regex:/^[\p{L}\p{N}_-]+$/u',
                'min:2',
                'max:50',
                Rule::unique('users', 'username')->ignore($id),
            ];
            $rules['password'] = [$id === null ? 'required' : 'nullable', 'string', 'min:8', 'confirmed'];
            $rules['role'] = [
                'required',
                Rule::in($id === null
                    ? [User::ROLE_USER, User::ROLE_ADMIN]
                    : [User::query()->findOrFail($id)->role]),
            ];
        }

        return Validator::make($data, $rules)->validate();
    }
}
