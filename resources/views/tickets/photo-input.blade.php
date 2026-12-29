<label class="photo-drop" for="{{ $id }}">
    <i class="bi bi-camera" aria-hidden="true"></i>
    <span><strong>Adicionar foto</strong><small>Tire na hora ou escolha da galeria (até 6)</small></span>
</label>
<input class="visually-hidden" type="file" id="{{ $id }}" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple data-photos>
<div class="photo-preview" data-preview-for="{{ $id }}"></div>
