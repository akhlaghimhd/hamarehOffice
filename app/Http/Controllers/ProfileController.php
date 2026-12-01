<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ProfileController extends Controller
{
    public function edit(Request $request): InertiaResponse
    {
        $user = $request->user();

        return Inertia::render('Profile/Edit', [
            'user' => $user->only('name', 'last_name', 'email', 'avatar_path'),
        ]);
    }

    public function updateAvatar(Request $request)
    {
        $data = $request->validate([
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'avatar_preset' => ['nullable', Rule::in(['orbit', 'fox', 'spark', 'bot', 'cat', 'plant', 'rocket', 'wave', 'moon', 'rainbow', 'heart', 'mushroom', 'none'])],
        ], [
            'avatar.image' => 'فایل آواتار باید تصویر باشد.',
            'avatar.mimes' => 'فرمت تصویر باید JPG، PNG یا WebP باشد.',
            'avatar.max' => 'حجم تصویر نباید بیشتر از ۲ مگابایت باشد.',
            'avatar_preset.in' => 'آواتار انتخاب‌شده معتبر نیست.',
        ]);

        $user = $request->user();
        $oldPath = $user->avatar_path;

        if ($request->file('avatar')) {
            $user->avatar_path = $request->file('avatar')->store('avatars', 'public');
        } elseif (($data['avatar_preset'] ?? null) === 'none') {
            $user->avatar_path = null;
        } elseif (! empty($data['avatar_preset'])) {
            $user->avatar_path = 'preset:'.$data['avatar_preset'];
        }

        $user->save();

        if ($oldPath && $oldPath !== $user->avatar_path && ! str_starts_with($oldPath, 'preset:')) {
            Storage::disk('public')->delete($oldPath);
        }

        return back()->with('success', 'آواتار پروفایل شما به‌روزرسانی شد.');
    }
}
