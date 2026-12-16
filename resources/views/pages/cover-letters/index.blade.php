@extends('layouts.app')

@section('title', 'My Cover Letters — NootaResume')
@section('robots', 'noindex, nofollow')
@section('page_name', 'cover-letters')

@section('content')
  <main class="container page" style="min-height: 80vh; padding-top: 36px; padding-bottom: 64px;">
    <div class="page-head" style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 24px; gap: 16px; flex-wrap: wrap;">
      <div>
        <h1 style="font-size: 28px; margin-bottom: 4px;">Cover Letters</h1>
        <p class="muted">{{ $coverLetters->count() }} {{ Str::plural('cover letter', $coverLetters->count()) }} created</p>
      </div>
      <div style="display: flex; gap: 10px; align-items: center;">
        <a href="{{ route('resumes.index') }}" class="btn btn-secondary" style="display: inline-flex; align-items: center; gap: 6px;">
          <x-icon name="page" size="16" />
          <span>My Resumes</span>
        </a>
        <button type="button" class="btn btn-primary" onclick="document.getElementById('newCoverLetterModal').showModal()" style="display: inline-flex; align-items: center; gap: 6px;">
          <x-icon name="plus" size="16" />
          <span>New cover letter</span>
        </button>
      </div>
    </div>

    @if($coverLetters->isEmpty())
      <div class="empty-state" style="text-align: center; padding: 64px 20px; background: var(--surface); border: 1px dashed var(--border-strong); border-radius: 14px; margin-top: 20px;">
        <div style="margin-bottom: 12px; color: var(--muted); display: flex; justify-content: center;">
          <x-icon name="mail" size="44" />
        </div>
        <h3 style="font-size: 18px; font-weight: 700; margin-bottom: 8px;">No cover letters yet</h3>
        <p class="muted" style="max-width: 440px; margin: 0 auto 20px;">Create a tailored cover letter that matches your resume design—or pre-fill your contact details directly from an existing resume.</p>
        <button type="button" class="btn btn-primary btn-lg" onclick="document.getElementById('newCoverLetterModal').showModal()">
          Create your first cover letter
        </button>
      </div>
    @else
      <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 24px;">
        @foreach($coverLetters as $letter)
          <div style="background: var(--surface); border: 1px solid var(--border); border-radius: 12px; overflow: hidden; display: flex; flex-direction: column; box-shadow: var(--shadow-sm);">
            <a href="{{ route('cover-letters.edit', $letter) }}" style="display: block; position: relative; height: 260px; padding: 20px 24px 0; background: var(--bg); border-bottom: 1px solid var(--border); overflow: hidden; text-decoration: none;">
              <div class="doc-card-thumb"
                   data-doc-kind="cover-letter"
                   data-template="{{ $letter->template }}"
                   data-color="{{ $letter->color }}"
                   data-doc-json='@json($letter->data)'
                   style="width: 100%; border-radius: 6px 6px 0 0; box-shadow: 0 4px 14px rgba(0,0,0,0.08); background: #ffffff;">
              </div>
            </a>
            <div style="padding: 16px; flex: 1; display: flex; flex-direction: column; justify-content: space-between;">
              <div>
                <h3 style="font-size: 16px; font-weight: 600; margin: 0 0 6px;">
                  <a href="{{ route('cover-letters.edit', $letter) }}" style="color: inherit; text-decoration: none;">{{ $letter->title }}</a>
                </h3>
                <div style="display: flex; align-items: center; gap: 8px; font-size: 12.5px; color: var(--muted); margin-bottom: 12px;">
                  <span style="display: inline-block; width: 10px; height: 10px; border-radius: 50%; background: {{ $letter->color }};"></span>
                  <span style="text-transform: capitalize;">{{ $letter->template }}</span>
                  <span>&middot;</span>
                  <span>{{ $letter->updated_at->diffForHumans() }}</span>
                </div>
              </div>
              <div style="display: flex; align-items: center; gap: 8px; border-top: 1px solid var(--border); padding-top: 12px;">
                <a href="{{ route('cover-letters.edit', $letter) }}" class="btn btn-sm btn-primary" style="flex: 1; text-align: center;">Edit</a>
                <a href="{{ route('cover-letters.export.pdf', $letter) }}" class="btn btn-sm btn-secondary" title="Download PDF" aria-label="Download PDF">
                  <x-icon name="download" size="14" />
                </a>
                <form action="{{ route('cover-letters.duplicate', $letter) }}" method="POST" style="margin: 0;">
                  @csrf
                  <button type="submit" class="btn btn-sm btn-secondary" title="Duplicate" aria-label="Duplicate">
                    <x-icon name="copy" size="14" />
                  </button>
                </form>
                <form action="{{ route('cover-letters.destroy', $letter) }}" method="POST" onsubmit="return confirm('Delete this cover letter?');" style="margin: 0;">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-sm btn-ghost" style="color: var(--danger);" title="Delete" aria-label="Delete">
                    <x-icon name="trash" size="14" />
                  </button>
                </form>
              </div>
            </div>
          </div>
        @endforeach
      </div>
    @endif
  </main>

  <dialog id="newCoverLetterModal" class="modal" style="border: none; border-radius: 16px; padding: 0; max-width: 540px; width: 92%; box-shadow: var(--shadow-lg); background: var(--surface);">
    <div style="padding: 22px 24px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center;">
      <div>
        <h2 style="font-size: 19px; margin: 0 0 4px;">Create Cover Letter</h2>
        <p class="muted" style="margin: 0; font-size: 13px;">Choose a title, layout style, or pre-fill from a resume.</p>
      </div>
      <button type="button" onclick="document.getElementById('newCoverLetterModal').close()" style="background: none; border: none; font-size: 24px; cursor: pointer; color: var(--muted);">&times;</button>
    </div>
    <form action="{{ route('cover-letters.create') }}" method="GET" style="padding: 24px; display: flex; flex-direction: column; gap: 16px;">
      <div class="field">
        <label for="clTitle">Cover letter title</label>
        <input id="clTitle" name="title" type="text" value="Cover Letter" required>
      </div>
      <div class="grid-2">
        <div class="field">
          <label for="clTemplate">Template</label>
          <select id="clTemplate" name="template" style="width: 100%; padding: 9px 12px; border: 1px solid var(--border-strong); border-radius: 8px; background: var(--surface); font: inherit;">
            <option value="classic">Classic</option>
            <option value="modern">Modern</option>
            <option value="executive">Executive</option>
            <option value="minimal">Minimal</option>
            <option value="atelier">Atelier</option>
          </select>
        </div>
        <div class="field">
          <label for="clColor">Accent color</label>
          <select id="clColor" name="color" style="width: 100%; padding: 9px 12px; border: 1px solid var(--border-strong); border-radius: 8px; background: var(--surface); font: inherit;">
            <option value="#18181b">Charcoal (#18181b)</option>
            <option value="#0f3a5c">Navy (#0f3a5c)</option>
            <option value="#2f54eb">Royal Blue (#2f54eb)</option>
            <option value="#0f766e">Teal (#0f766e)</option>
            <option value="#9f1239">Burgundy (#9f1239)</option>
          </select>
        </div>
      </div>
      @if($resumes->isNotEmpty())
        <div class="field">
          <label for="clResumeId">Pre-fill sender details from resume (optional)</label>
          <select id="clResumeId" name="resume_id" style="width: 100%; padding: 9px 12px; border: 1px solid var(--border-strong); border-radius: 8px; background: var(--surface); font: inherit;">
            <option value="">Start from blank template</option>
            @foreach($resumes as $res)
              <option value="{{ $res->id }}">{{ $res->title }}</option>
            @endforeach
          </select>
        </div>
      @endif
      <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 6px;">
        <button type="button" class="btn btn-secondary" onclick="document.getElementById('newCoverLetterModal').close()">Cancel</button>
        <button type="submit" class="btn btn-primary">Create &amp; Edit</button>
      </div>
    </form>
  </dialog>
@endsection

@push('scripts')
  <script src="{{ asset('js/documents.js') }}"></script>
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      document.querySelectorAll('.doc-card-thumb').forEach((el) => {
        try {
          const data = JSON.parse(el.dataset.docJson || '{}');
          window.CVDocs.mountDocThumb(el, el.dataset.docKind, data, el.dataset.template, el.dataset.color);
        } catch (err) {
          console.warn('Could not render document thumbnail', err);
        }
      });
    });
  </script>
@endpush

