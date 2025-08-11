$(document).ready(function (e) {
  $("form[name='bugreport']").submit(function (e) {
    e.preventDefault();
    var form_data = new FormData(this);
    $.ajax({
      url: "/src/templates/modal_bugreport.php",
      type: "POST",
      data: form_data,
      contentType: false,
      processData: false,
      cache: false,
      success: function (msg) {
        let ret;
        try {
          ret = JSON.parse(msg);
        } catch (err) {
          ret = { success: false, message: "Internal server error" };
        }
        const alert_type = ret.success ? "success" : "danger";
        const html = `<div class="alert alert-${alert_type}" role="alert">${ret.message}</div>`;
        $("#thanks").html(html);
        if (ret.success) $(".modal-footer").hide();
      },
    });
  });

  $("#bugreport_modal").on("hidden.bs.modal", function () {
    const form = $("form[name='bugreport']")[0];

    form.reset();

    $("#thanks").empty();
    $(".modal-footer").show();
    $("#bug_pdf_err").addClass("d-none");
  });
});
