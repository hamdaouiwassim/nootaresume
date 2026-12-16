@extends('layouts.admin')

@section('title', 'Edit Blog Post — Admin NootaResume')

@push('styles')
  <link href="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.snow.css" rel="stylesheet">
  <style>
    .ql-toolbar.ql-snow {
      border: 1px solid #cbd5e1;
      border-top-left-radius: 8px;
      border-top-right-radius: 8px;
      background: #f8fafc;
    }
    .ql-container.ql-snow {
      border: 1px solid #cbd5e1;
      border-top: none;
      border-bottom-left-radius: 8px;
      border-bottom-right-radius: 8px;
      font-family: inherit;
      font-size: 15px;
      background: #ffffff;
      min-height: 280px;
    }
    .ql-editor {
      min-height: 280px;
      line-height: 1.7;
      color: #1e293b;
    }
    .ql-editor p {
      margin-bottom: 12px;
    }
    .img-preview-box {
      max-height: 220px;
      border-radius: 8px;
      overflow: hidden;
      margin-top: 12px;
      border: 1px solid #e2e8f0;
      position: relative;
    }
    .img-preview-box img {
      width: 100%;
      height: 220px;
      object-fit: cover;
      display: block;
    }
  </style>
@endpush

@section('content')
  <div style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: flex-end;">
    <div>
      <a href="{{ route('admin.blog.index') }}" style="color: #64748b; text-decoration: none; font-size: 13.5px; display: inline-flex; align-items: center; gap: 4px; margin-bottom: 8px;">
        &larr; Back to posts
      </a>
      <h1 style="font-size: 26px; margin: 0; font-weight: 700;">Edit Blog Post</h1>
    </div>
    @if($post->status === 'published')
      <a href="{{ route('blog.show', $post->slug) }}" target="_blank" class="btn" style="background: #f1f5f9; color: #334155; text-decoration: none; padding: 8px 16px; border-radius: 8px; font-weight: 600; font-size: 13.5px; display: inline-flex; align-items: center; gap: 6px;">
        View on Website &nearr;
      </a>
    @endif
  </div>

  <div class="admin-card">
    <form id="postForm" action="{{ route('admin.blog.update', $post) }}" method="POST" enctype="multipart/form-data" style="padding: 28px;">
      @csrf
      @method('PUT')

      <!-- Post Title -->
      <div style="margin-bottom: 22px;">
        <label style="display: block; font-weight: 600; font-size: 14px; margin-bottom: 6px; color: #0f172a;">Title *</label>
        <input type="text" name="title" id="postTitle" value="{{ old('title', $post->title) }}" required placeholder="e.g. 10 Resume Mistakes to Avoid in 2026" style="width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 15px; font-weight: 500;">
        @error('title') <span style="color: #ef4444; font-size: 13px;">{{ $message }}</span> @enderror
      </div>

      <!-- Slug and Category -->
      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 22px;">
        <div>
          <label style="display: block; font-weight: 600; font-size: 14px; margin-bottom: 6px; color: #0f172a;">Slug (URL identifier)</label>
          <input type="text" name="slug" id="postSlug" value="{{ old('slug', $post->slug) }}" required placeholder="e.g. 10-resume-mistakes-2026" style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px;">
          @error('slug') <span style="color: #ef4444; font-size: 13px;">{{ $message }}</span> @enderror
        </div>

        <div>
          <label style="display: block; font-weight: 600; font-size: 14px; margin-bottom: 6px; color: #0f172a;">Category</label>
          <input type="text" name="category" value="{{ old('category', $post->category) }}" list="categoryList" placeholder="e.g. Resume Tips, Career Advice" style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px;">
          <datalist id="categoryList">
            <option value="Resume Tips">
            <option value="Career Advice">
            <option value="Interview Guide">
            <option value="Job Search">
            <option value="Templates">
          </datalist>
          @error('category') <span style="color: #ef4444; font-size: 13px;">{{ $message }}</span> @enderror
        </div>
      </div>

      <!-- Featured Image Upload & URL Section -->
      <div style="margin-bottom: 24px; padding: 20px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px;">
        <label style="display: block; font-weight: 600; font-size: 14px; margin-bottom: 8px; color: #0f172a;">Featured Image</label>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
          <!-- Upload from device -->
          <div>
            <label style="display: block; font-size: 12.5px; font-weight: 600; color: #64748b; margin-bottom: 6px;">Upload new image file</label>
            <input type="file" name="featured_image_file" id="featuredImageFile" accept="image/jpeg,image/png,image/webp,image/gif" style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 13px; background: #fff;">
            <div style="font-size: 11.5px; color: #94a3b8; margin-top: 4px;">Supports JPG, PNG, WEBP, GIF up to 5MB</div>
            @error('featured_image_file') <span style="color: #ef4444; font-size: 13px;">{{ $message }}</span> @enderror
          </div>

          <!-- Or Image URL -->
          <div>
            <label style="display: block; font-size: 12.5px; font-weight: 600; color: #64748b; margin-bottom: 6px;">Or image URL</label>
            <input type="text" name="featured_image" id="featuredImageUrl" value="{{ old('featured_image', $post->featured_image) }}" placeholder="https://images.unsplash.com/..." style="width: 100%; padding: 9px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 13px;">
            <div style="font-size: 11.5px; color: #94a3b8; margin-top: 4px;">External or internal image link</div>
            @error('featured_image') <span style="color: #ef4444; font-size: 13px;">{{ $message }}</span> @enderror
          </div>
        </div>

        @if($post->featured_image)
          <div style="margin-top: 14px; display: flex; align-items: center; gap: 8px;">
            <label style="display: inline-flex; align-items: center; gap: 6px; font-size: 13px; color: #dc2626; cursor: pointer; font-weight: 500;">
              <input type="checkbox" name="remove_featured_image" value="1" id="removeImgCheckbox">
              Remove current featured image
            </label>
          </div>
        @endif

        <!-- Live / Current Preview Box -->
        <div id="imgPreviewBox" class="img-preview-box" style="{{ $post->featured_image ? 'display: block;' : 'display: none;' }}">
          <img id="imgPreview" src="{{ $post->featured_image ? (Str::startsWith($post->featured_image, ['http://', 'https://']) ? $post->featured_image : asset($post->featured_image)) : '' }}" alt="Featured Image Preview">
          <button type="button" id="clearPreviewBtn" style="position: absolute; top: 10px; right: 10px; background: rgba(15,23,42,0.75); color: #fff; border: none; padding: 4px 10px; border-radius: 6px; font-size: 12px; cursor: pointer;">Clear preview</button>
        </div>
      </div>

      <!-- Short Excerpt -->
      <div style="margin-bottom: 22px;">
        <label style="display: block; font-weight: 600; font-size: 14px; margin-bottom: 6px; color: #0f172a;">Short Excerpt (summary for previews)</label>
        <textarea name="excerpt" rows="2" placeholder="Brief summary of the article..." style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px;">{{ old('excerpt', $post->excerpt) }}</textarea>
        @error('excerpt') <span style="color: #ef4444; font-size: 13px;">{{ $message }}</span> @enderror
      </div>

      <!-- Rich Text Editor for Content -->
      <div style="margin-bottom: 24px;">
        <label style="display: block; font-weight: 600; font-size: 14px; margin-bottom: 6px; color: #0f172a;">Article Content (Rich Text Editor) *</label>
        
        <!-- Quill Editor Container -->
        <div id="quillEditor">{!! old('content', $post->content) !!}</div>
        
        <!-- Hidden input synced with Quill content -->
        <textarea name="content" id="postContent" style="display: none;" required>{{ old('content', $post->content) }}</textarea>
        @error('content') <span style="color: #ef4444; font-size: 13px;">{{ $message }}</span> @enderror
      </div>

      <!-- Status and Reading Time -->
      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 24px;">
        <div>
          <label style="display: block; font-weight: 600; font-size: 14px; margin-bottom: 6px; color: #0f172a;">Publication Status *</label>
          <select name="status" style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; background: #fff;">
            <option value="published" {{ old('status', $post->status) === 'published' ? 'selected' : '' }}>Published (Live immediately)</option>
            <option value="draft" {{ old('status', $post->status) === 'draft' ? 'selected' : '' }}>Draft (Private)</option>
          </select>
          @error('status') <span style="color: #ef4444; font-size: 13px;">{{ $message }}</span> @enderror
        </div>

        <div>
          <label style="display: block; font-weight: 600; font-size: 14px; margin-bottom: 6px; color: #0f172a;">Estimated Reading Time</label>
          <input type="text" name="reading_time" value="{{ old('reading_time', $post->reading_time) }}" placeholder="e.g. 5 min read" style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px;">
          @error('reading_time') <span style="color: #ef4444; font-size: 13px;">{{ $message }}</span> @enderror
        </div>
      </div>

      <div style="font-size: 13px; color: #64748b; margin-bottom: 24px; padding: 12px 16px; background: #f8fafc; border-radius: 8px;">
        <span>Views: <strong style="color: #0f172a;">{{ number_format($post->views) }}</strong></span> &bull;
        <span>Created: {{ $post->created_at->format('M d, Y') }}</span>
        @if($post->published_at)
          &bull; <span>Published: {{ $post->published_at->format('M d, Y H:i') }}</span>
        @endif
      </div>

      <!-- Action Buttons -->
      <div style="display: flex; gap: 12px; justify-content: flex-end; border-top: 1px solid #e2e8f0; padding-top: 20px;">
        <a href="{{ route('admin.blog.index') }}" class="btn btn-secondary" style="padding: 10px 18px; border: 1px solid #cbd5e1; border-radius: 8px; text-decoration: none; color: #334155; font-weight: 500;">Cancel</a>
        <button type="submit" class="btn btn-primary" style="background: #2563eb; color: #fff; border: none; padding: 10px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; font-size: 14px;">
          Save Changes
        </button>
      </div>
    </form>
  </div>
@endsection

@push('scripts')
  <script src="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.js"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      // Initialize Quill Rich Text Editor
      const quill = new Quill('#quillEditor', {
        theme: 'snow',
        placeholder: 'Write your comprehensive article here...',
        modules: {
          toolbar: [
            [{ 'header': [2, 3, false] }],
            ['bold', 'italic', 'underline', 'strike'],
            ['blockquote', 'code-block'],
            [{ 'list': 'ordered' }, { 'list': 'bullet' }],
            ['link', 'clean']
          ]
        }
      });

      const contentInput = document.getElementById('postContent');
      const form = document.getElementById('postForm');

      // Sync on form submit
      form.addEventListener('submit', function () {
        contentInput.value = quill.root.innerHTML;
      });

      // Featured Image Live Preview
      const fileInput = document.getElementById('featuredImageFile');
      const urlInput = document.getElementById('featuredImageUrl');
      const previewBox = document.getElementById('imgPreviewBox');
      const previewImg = document.getElementById('imgPreview');
      const clearBtn = document.getElementById('clearPreviewBtn');
      const removeCheckbox = document.getElementById('removeImgCheckbox');

      function showPreview(src) {
        if (src) {
          previewImg.src = src;
          previewBox.style.display = 'block';
          if (removeCheckbox) removeCheckbox.checked = false;
        } else {
          previewBox.style.display = 'none';
          previewImg.src = '';
        }
      }

      fileInput.addEventListener('change', function () {
        if (this.files && this.files[0]) {
          const reader = new FileReader();
          reader.onload = function (e) {
            showPreview(e.target.result);
          };
          reader.readAsDataURL(this.files[0]);
        }
      });

      urlInput.addEventListener('input', function () {
        if (this.value.trim().length > 10 && !fileInput.files.length) {
          showPreview(this.value.trim());
        }
      });

      clearBtn.addEventListener('click', function () {
        fileInput.value = '';
        urlInput.value = '';
        showPreview(null);
      });

      if (removeCheckbox) {
        removeCheckbox.addEventListener('change', function () {
          if (this.checked) {
            previewBox.style.display = 'none';
          } else {
            if (urlInput.value || previewImg.getAttribute('src')) {
              previewBox.style.display = 'block';
            }
          }
        });
      }
    });
  </script>
@endpush
