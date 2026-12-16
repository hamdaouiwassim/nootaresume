@extends('layouts.app')

@section('title', 'Work Certificates — NootaResume')
@section('page_name', 'work-certificates')

@section('content')
  <main class="container page" style="min-height: 80vh; padding-top: 36px; padding-bottom: 64px;">
    <div class="page-head" style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 24px; gap: 16px; flex-wrap: wrap;">
      <div>
        <h1 style="font-size: 28px; margin-bottom: 4px;">Work Certificates</h1>
        <p class="muted">{{ $certificates->count() }} {{ Str::plural('certificate', $certificates->count()) }} created</p>
      </div>
      <div style="display: flex; gap: 10px; align-items: center;">
        <a href="{{ route('resumes.index') }}" class="btn btn-secondary" style="display: inline-flex; align-items: center; gap: 6px;">
          <x-icon name="page" size="16" />
          <span>My Resumes</span>
        </a>
        <button type="button" class="btn btn-primary" onclick="document.getElementById('newWorkCertModal').showModal()" style="display: inline-flex; align-items: center; gap: 6px;">
          <x-icon name="plus" size="16" />
          <span>New work certificate</span>
        </button>
      </div>
    </div>

    @if($certificates->isEmpty())
      <div class="empty-state" style="text-align: center; padding: 64px 20px; background: var(--surface); border: 1px dashed var(--border-strong); border-radius: 14px; margin-top: 20px;">
        <div style="margin-bottom: 12px; color: var(--muted); display: flex; justify-content: center;">
          <x-icon name="badge-check" size="44" />
        </div>
        <h3 style="font-size: 18px; font-weight: 700; margin-bottom: 8px;">No work certificates yet</h3>
        <p class="muted" style="max-width: 440px; margin: 0 auto 20px;">Generate official certificates of employment, experience letters, and signed tenure verifications with company logos and stamps.</p>
        <button type="button" class="btn btn-primary btn-lg" onclick="document.getElementById('newWorkCertModal').showModal()">
          Create your first work certificate
        </button>
      </div>
    @else
      <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 24px;">
        @foreach($certificates as $cert)
          <div style="background: var(--surface); border: 1px solid var(--border); border-radius: 12px; overflow: hidden; display: flex; flex-direction: column; box-shadow: var(--shadow-sm);">
            <a href="{{ route('work-certificates.edit', $cert) }}" style="display: block; position: relative; height: 260px; padding: 20px 24px 0; background: var(--bg); border-bottom: 1px solid var(--border); overflow: hidden; text-decoration: none;">
              <div class="doc-card-thumb"
                   data-doc-kind="work-certificate"
                   data-template="{{ $cert->template }}"
                   data-color="{{ $cert->color }}"
                   data-doc-json='@json($cert->data)'
                   style="width: 100%; border-radius: 6px 6px 0 0; box-shadow: 0 4px 14px rgba(0,0,0,0.08); background: #ffffff;">
              </div>
            </a>
            <div style="padding: 16px; flex: 1; display: flex; flex-direction: column; justify-content: space-between;">
              <div>
                <h3 style="font-size: 16px; font-weight: 600; margin: 0 0 6px;">
                  <a href="{{ route('work-certificates.edit', $cert) }}" style="color: inherit; text-decoration: none;">{{ $cert->title }}</a>
                </h3>
                <div style="display: flex; align-items: center; gap: 8px; font-size: 12.5px; color: var(--muted); margin-bottom: 12px;">
                  <span style="display: inline-block; width: 10px; height: 10px; border-radius: 50%; background: {{ $cert->color }};"></span>
                  <span style="text-transform: capitalize;">{{ $cert->template }}</span>
                  <span>&middot;</span>
                  <span>{{ $cert->updated_at->diffForHumans() }}</span>
                </div>
              </div>
              <div style="display: flex; align-items: center; gap: 8px; border-top: 1px solid var(--border); padding-top: 12px;">
                <a href="{{ route('work-certificates.edit', $cert) }}" class="btn btn-sm btn-primary" style="flex: 1; text-align: center;">Edit</a>
                <a href="{{ route('work-certificates.export.pdf', $cert) }}" class="btn btn-sm btn-secondary" title="Download PDF" aria-label="Download PDF">
                  <x-icon name="download" size="14" />
                </a>
                <form action="{{ route('work-certificates.duplicate', $cert) }}" method="POST" style="margin: 0;">
                  @csrf
                  <button type="submit" class="btn btn-sm btn-secondary" title="Duplicate" aria-label="Duplicate">
                    <x-icon name="copy" size="14" />
                  </button>
                </form>
                <form action="{{ route('work-certificates.destroy', $cert) }}" method="POST" onsubmit="return confirm('Delete this work certificate?');" style="margin: 0;">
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

  <dialog id="newWorkCertModal" class="modal" style="border: none; border-radius: 16px; padding: 0; max-width: 540px; width: 92%; box-shadow: var(--shadow-lg); background: var(--surface);">
    <div style="padding: 22px 24px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center;">
      <div>
        <h2 style="font-size: 19px; margin: 0 0 4px;">Create Work Certificate</h2>
        <p class="muted" style="margin: 0; font-size: 13px;">Choose a document title and formal layout.</p>
      </div>
      <button type="button" onclick="document.getElementById('newWorkCertModal').close()" style="background: none; border: none; font-size: 24px; cursor: pointer; color: var(--muted);">&times;</button>
    </div>
    <form action="{{ route('work-certificates.create') }}" method="GET" style="padding: 24px; display: flex; flex-direction: column; gap: 16px;">
      <div class="field">
        <label for="wcTitle">Certificate title</label>
        <input id="wcTitle" name="title" type="text" value="Employment Certificate" required>
      </div>
      <div class="grid-2">
        <div class="field">
          <label for="wcTemplate">Template</label>
          <select id="wcTemplate" name="template" style="width: 100%; padding: 9px 12px; border: 1px solid var(--border-strong); border-radius: 8px; background: var(--surface); font: inherit;">
            <option value="official">Official Seal</option>
            <option value="classic">Classic Letterhead</option>
            <option value="modern">Modern Corporate</option>
            <option value="executive">Executive Crest</option>
            <option value="atelier">Atelier Formal</option>
          </select>
        </div>
        <div class="field">
          <label for="wcColor">Accent color</label>
          <select id="wcColor" name="color" style="width: 100%; padding: 9px 12px; border: 1px solid var(--border-strong); border-radius: 8px; background: var(--surface); font: inherit;">
            <option value="#18181b">Charcoal (#18181b)</option>
            <option value="#0f3a5c">Navy (#0f3a5c)</option>
            <option value="#2f54eb">Royal Blue (#2f54eb)</option>
            <option value="#0f766e">Teal (#0f766e)</option>
            <option value="#9f1239">Burgundy (#9f1239)</option>
          </select>
        </div>
      </div>
      <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 6px;">
        <button type="button" class="btn btn-secondary" onclick="document.getElementById('newWorkCertModal').close()">Cancel</button>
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

