<?php

use App\Domain\Content\Services\MediaUploadService;
use App\Domain\IdentityAndAccess\Actions\UpdateProfileAction;
use App\Domain\IdentityAndAccess\Models\Profile;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new class extends Component {
    use WithFileUploads;

    public string $bio             = '';
    public string $location        = '';
    public string $website         = '';
    public ?string $avatar_url     = null;
    public ?string $cover_image_url = null;

    public $avatarUpload;
    public $coverUpload;

    public function mount(): void
    {
        $profile = auth()->user()->profile;

        if ($profile) {
            $this->bio              = $profile->bio ?? '';
            $this->location         = $profile->location ?? '';
            $this->website          = $profile->website ?? '';
            $this->avatar_url       = $profile->avatar_url;
            $this->cover_image_url  = $profile->cover_image_url;
        }
    }

    public function rules(): array
    {
        return [
            'bio'           => 'nullable|string|max:500',
            'location'      => 'nullable|string|max:100',
            'website'       => 'nullable|url|max:255',
            'avatarUpload'  => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'coverUpload'   => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ];
    }

    public function save(): void
    {
        $this->validate();

        $user    = auth()->user();
        $profile = $user->profile ?? Profile::create(['user_id' => $user->id]);

        $mediaService = app(MediaUploadService::class);

        $data = [
            'bio'      => $this->bio,
            'location' => $this->location,
            'website'  => $this->website,
        ];

        if ($this->avatarUpload) {
            $result = $mediaService->upload($this->avatarUpload);
            $data['avatar_url'] = \Illuminate\Support\Facades\Storage::url($result['file_path']);
        }

        if ($this->coverUpload) {
            $result = $mediaService->upload($this->coverUpload);
            $data['cover_image_url'] = \Illuminate\Support\Facades\Storage::url($result['file_path']);
        }

        app(UpdateProfileAction::class)->execute($profile, $data);

        session()->flash('status', 'Profile updated.');
        $this->redirect(route('profile.show', $user), navigate: true);
    }
}; ?>

<div>
    <div class="py-6">
        <div class="max-w-xl mx-auto px-4 sm:px-6">

            <div class="flex items-center gap-3 mb-4">
                <a href="{{ route('profile.show', auth()->user()) }}" class="inline-flex items-center gap-1.5 text-sm text-gray-500 hover:text-gray-800 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    Back
                </a>
                <h1 class="text-lg font-semibold text-gray-900">Edit Profile</h1>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <form wire:submit="save" class="space-y-5">

                    {{-- Avatar --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Avatar</label>
                        <div class="flex items-center gap-4">
                            <img
                                src="{{ $avatar_url ?? 'https://ui-avatars.com/api/?name='.urlencode(auth()->user()->name).'&size=64&background=7C3AED&color=ffffff' }}"
                                alt="Current avatar"
                                class="w-16 h-16 rounded-full object-cover border-2 border-gray-100"
                            />
                            <input
                                wire:model="avatarUpload"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                class="block text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-medium file:bg-purple-50 file:text-purple-700 hover:file:bg-purple-100"
                            />
                        </div>
                        @error('avatarUpload') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>

                    {{-- Cover image --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Cover Image</label>
                        @if($cover_image_url)
                            <img src="{{ $cover_image_url }}" alt="Cover" class="w-full h-24 object-cover rounded-xl border border-gray-200 mb-2" />
                        @else
                            <div class="w-full h-24 rounded-xl bg-gradient-to-br from-purple-600 to-violet-800 mb-2 flex items-center justify-center">
                                <span class="text-white text-xs opacity-70">No cover image</span>
                            </div>
                        @endif
                        <input
                            wire:model="coverUpload"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="block text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-medium file:bg-purple-50 file:text-purple-700 hover:file:bg-purple-100"
                        />
                        @error('coverUpload') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>

                    {{-- Bio --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Bio</label>
                        <textarea
                            wire:model="bio"
                            rows="3"
                            placeholder="Tell people about yourself…"
                            class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-purple-300 resize-none"
                        ></textarea>
                        @error('bio') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>

                    {{-- Location --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Location</label>
                        <input
                            wire:model="location"
                            type="text"
                            placeholder="City, Country"
                            class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-purple-300"
                        />
                        @error('location') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>

                    {{-- Website --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Website</label>
                        <input
                            wire:model="website"
                            type="url"
                            placeholder="https://yourwebsite.com"
                            class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-purple-300"
                        />
                        @error('website') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>

                    {{-- Actions --}}
                    <div class="flex justify-end gap-3 pt-2 border-t border-gray-100">
                        <a href="{{ route('profile.show', auth()->user()) }}" class="px-5 py-2 text-sm text-gray-600 hover:text-gray-800 transition">Cancel</a>
                        <button
                            type="submit"
                            class="px-5 py-2 bg-purple-600 text-white text-sm font-semibold rounded-full hover:bg-purple-700 transition shadow-sm"
                            wire:loading.attr="disabled"
                            wire:loading.class="opacity-75 cursor-not-allowed"
                        >
                            <span wire:loading.remove>Save changes</span>
                            <span wire:loading>Saving…</span>
                        </button>
                    </div>

                </form>
            </div>

        </div>
    </div>
</div>
