// Confirm before deleting, and shrink large photos in the browser before upload.
document.addEventListener('click', function (e) {
  var b = e.target.closest('[data-confirm]');
  if (b && !confirm(b.dataset.confirm)) e.preventDefault();
});
(function () {
  var input = document.getElementById('image');
  if (!input) return;
  var preview = document.getElementById('preview'), note = document.getElementById('image-note'), save = input.form.querySelector('.save button');
  var MAX = 1600;
  input.addEventListener('change', function () {
    var file = input.files[0];
    if (!file) return;
    save.disabled = true;
    var url = URL.createObjectURL(file), img = new Image();
    img.onload = function () {
      preview.src = url;
      preview.hidden = false;
      preview.parentNode.classList.remove('empty');
      note.textContent = 'New image selected. Press Save to put it on the website.';
      var k = Math.min(1, MAX / Math.max(img.naturalWidth, img.naturalHeight));
      var c = document.createElement('canvas');
      c.width = Math.round(img.naturalWidth * k);
      c.height = Math.round(img.naturalHeight * k);
      var x = c.getContext('2d');
      x.fillStyle = '#fff';
      x.fillRect(0, 0, c.width, c.height);
      x.drawImage(img, 0, 0, c.width, c.height);
      c.toBlob(function (blob) {
        try {
          var d = new DataTransfer();
          d.items.add(new File([blob], 'image.jpg', { type: 'image/jpeg' }));
          input.files = d.files;
        } catch (err) { /* older browser: the original file is sent */ }
        save.disabled = false;
      }, 'image/jpeg', 0.88);
    };
    img.onerror = function () {
      input.value = '';
      save.disabled = false;
      note.textContent = 'This file cannot be opened as an image. Please choose a JPG, PNG or WebP.';
    };
    img.src = url;
  });
})();
