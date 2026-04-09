<?php

use App\Domain\Content\Actions\CreatePostAction;
use App\Domain\Content\Services\MediaUploadService;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new class extends Component {
    use WithFileUploads;

    public string $body    = '';
    public array  $uploads = [];

    public function rules(): array
    {
        return [
            'body'      => 'required_without:uploads|string|max:5000',
            'uploads'   => 'array|max:10',
            'uploads.*' => 'file|max:51200',
        ];
    }

    public function submit(): void
    {
        $this->validate();

        $mediaService = app(MediaUploadService::class);
        $mediaItems   = [];

        foreach ($this->uploads as $order => $file) {
            $result = $mediaService->upload($file);
            $mediaItems[] = [
                'file_path'     => $result['file_path'],
                'type'          => $result['type'],
                'display_order' => $order,
                'alt_text'      => null,
            ];
        }

        $post = app(CreatePostAction::class)->execute(auth()->user(), $this->body, $mediaItems);
        $this->redirect('/feed', navigate: true);
    }
}; ?>

<div>
  {{-- Header --}}
  <div class="px-4 py-3 flex items-center gap-3" style="border-bottom:1px solid var(--border)">
    <a href="{{ route('feed') }}"
       class="text-sm font-medium transition"
       style="color:var(--text-2)"
       onmouseover="this.style.color='var(--text-1)'"
       onmouseout="this.style.color='var(--text-2)'">← Back</a>
    <span class="font-bold text-[17px]" style="color:var(--text-1)">New Post</span>
  </div>

  <div class="px-4 py-4">
    <div class="flex items-start gap-3">
      {{-- Avatar --}}
      @if(auth()->user()->profile?->avatar_url)
        <img src="{{ auth()->user()->profile->avatar_url }}"
             class="w-10 h-10 rounded-full object-cover flex-shrink-0" alt="">
      @else
        <div class="w-10 h-10 rounded-full flex items-center justify-center text-white text-sm font-bold flex-shrink-0"
             style="background:var(--accent)">
          {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
        </div>
      @endif

      <div class="flex-1 min-w-0">
        <form wire:submit="submit">

          {{-- Textarea --}}
          <textarea
            wire:model="body"
            rows="6"
            placeholder="What's on your mind?"
            class="w-full text-[18px] resize-none focus:outline-none placeholder-[var(--text-2)]"
            style="background:transparent;border:none;color:var(--text-1);min-height:120px;line-height:1.6"
          ></textarea>
          @error('body') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror

          <div class="mt-2" style="border-top:1px solid var(--border)"></div>

          {{-- Media upload area --}}
          <div class="mt-3">
            <label class="flex items-center gap-3 px-4 py-3 rounded-xl cursor-pointer transition border-2 border-dashed"
                   style="border-color:var(--border)"
                   onmouseover="this.style.borderColor='var(--accent)';this.style.background='var(--accent-bg)'"
                   onmouseout="this.style.borderColor='var(--border)';this.style.background='transparent'">
              <svg class="w-5 h-5 flex-shrink-0" style="color:var(--text-2)" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
              </svg>
              <span class="text-sm" style="color:var(--text-2)">Add photos or videos</span>
              <input wire:model="uploads" type="file" multiple
                     accept="image/jpeg,image/png,image/webp,video/mp4,video/webm"
                     class="hidden">
            </label>
            @error('uploads.*') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror

            @if(count($uploads))
              <div class="mt-3 grid grid-cols-4 gap-2">
                @foreach($uploads as $upload)
                  @if(str_starts_with($upload->getMimeType() ?? '', 'image/'))
                    <img src="{{ $upload->temporaryUrl() }}"
                         class="h-20 w-full object-cover rounded-xl"
                         style="border:1px solid var(--border)">
                  @else
                    <div class="h-20 w-full flex flex-col items-center justify-center rounded-xl text-xs gap-1"
                         style="background:var(--bg-input);border:1px solid var(--border);color:var(--text-2)">
                      <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/>
                      </svg>
                      video
                    </div>
                  @endif
                @endforeach
              </div>
            @endif
          </div>

          {{-- Bottom bar --}}
          <div class="flex items-center justify-between mt-4 pt-3" style="border-top:1px solid var(--border)">
            <span class="text-xs" style="color:var(--text-2)">{{ strlen($body) }}/5000</span>
            <div class="flex items-center gap-3">
              <a href="{{ route('feed') }}"
                 class="px-4 py-2 text-sm transition rounded-full"
                 style="color:var(--text-2)"
                 onmouseover="this.style.background='var(--bg-hover)'"
                 onmouseout="this.style.background='transparent'">Cancel</a>
              <button type="submit"
                      wire:loading.attr="disabled"
                      class="px-6 py-2 text-white text-sm font-bold rounded-full transition disabled:opacity-50"
                      style="background:var(--accent)"
                      onmouseover="this.style.background='var(--accent-h)'"
                      onmouseout="this.style.background='var(--accent)'">
                <span wire:loading.remove>Post</span>
                <span wire:loading>Posting…</span>
              </button>
            </div>
          </div>

        </form>
      </div>
    </div>
  </div>
</div>
