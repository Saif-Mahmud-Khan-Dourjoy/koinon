$(document).ready(function () {
  if ($(".datepicker").length) {
    $(".datepicker").datepicker({
      dateFormat: "dd.mm.yy",
      firstDay: 1,
    });
  }
  if ($(".timepicker").length) {
    $(".timepicker").timepicker({
      dateFormat: "HH:ii",
      firstDay: 1,
    });
  }
});
