<x-layouts.app title="Profil Saya">
    <div class="max-w-3xl mx-auto">
        <h2 class="text-2xl font-bold text-slate-800 mb-6">Profil Saya</h2>

        @if (session('success'))
            <div role="status" class="alert alert-success mb-4 rounded-xl shadow-sm">
                <i class="fas fa-circle-check"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        <div class="card bg-base-100 shadow-sm rounded-2xl border border-slate-200">
            <div class="px-6 py-5 border-b border-slate-200 flex items-center gap-4">
                <div class="flex items-center justify-center rounded-full w-12 h-12 bg-primary text-primary-content shrink-0">
                    <i class="fas fa-user"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="font-bold text-slate-800 break-words">{{ $user->nama }}</h3>
                    <p class="text-sm text-slate-500 break-words">{{ $user->email }} · {{ ucfirst($user->role) }}</p>
                </div>
            </div>

            <form method="POST" action="{{ route('profile.password') }}" class="card-body p-6 gap-5">
                @csrf
                @method('PUT')
                <h3 class="font-semibold text-slate-800">Ubah Kata Sandi</h3>

                @foreach ([
                    'current_password' => 'Kata sandi saat ini',
                    'password' => 'Kata sandi baru',
                    'password_confirmation' => 'Konfirmasi kata sandi baru',
                ] as $field => $label)
                    <div class="form-control">
                        <label for="{{ $field }}" class="block text-sm font-semibold text-gray-700 mb-2">{{ $label }}</label>
                        <input id="{{ $field }}" name="{{ $field }}" type="password" required
                               autocomplete="{{ $field === 'current_password' ? 'current-password' : 'new-password' }}"
                               class="input input-bordered border-2 rounded-lg p-2 w-full @error($field) input-error @enderror"
                               @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                        @if ($field === 'password')
                            <p class="mt-1 text-xs text-slate-500">Minimal 8 karakter dengan huruf besar, huruf kecil, dan angka. Maksimal 72 byte.</p>
                        @endif
                        @error($field)
                            <p id="{{ $field }}-error" class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach

                <div class="flex justify-end">
                    <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 bg-primary hover:bg-primary/90 text-white rounded-xl text-sm font-semibold transition">
                        <i class="fas fa-lock"></i> Simpan Kata Sandi
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-layouts.app>
