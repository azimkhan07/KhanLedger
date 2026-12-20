<script src="{{ asset('assets/js/jquery-3.6.0.min.js') }}"></script>
<script src="{{ asset('assets/js/popper.min.js') }}"></script>
<script src="{{ asset('assets/js/bootstrap.min.js') }}"></script>
<script src="{{ asset('assets/js/feather.min.js') }}"></script>
<script src="{{ asset('assets/plugins/slimscroll/jquery.slimscroll.min.js') }}"></script>
<script src="{{ asset('assets/js/script.js') }}"></script>
<script src="{{ asset('assets/plugins/select2/js/select2.min.js') }}"></script>
<script src="{{ asset('assets/plugins/toastr/toastr.min.js') }}"></script>
<script>
window.formToObject = function (form) {
  const data = {};
  const formData = new FormData(form);
  for (const [key, value] of formData.entries()) {
    if (Object.prototype.hasOwnProperty.call(data, key)) {
      if (!Array.isArray(data[key])) data[key] = [data[key]];
      data[key].push(value);
    } else {
      data[key] = value;
    }
  }
  return data;
};

document.addEventListener('DOMContentLoaded', function () {
  if (!(window.jQuery && jQuery.fn.select2)) return;
  jQuery('select.select2-single').each(function () {
    var $el = jQuery(this);
    if ($el.hasClass('select2-hidden-accessible')) return;
    $el.select2({ width: '100%', placeholder: $el.data('placeholder') || 'Select', allowClear: !$el.prop('required') });
  });
  jQuery('select[multiple]:not(.select2-multi)').each(function () {
    var $el = jQuery(this);
    if ($el.hasClass('select2-hidden-accessible')) return;
    $el.addClass('select2-multi').select2({ width: '100%', placeholder: $el.data('placeholder') || 'Select', closeOnSelect: false });
  });
});
</script>
