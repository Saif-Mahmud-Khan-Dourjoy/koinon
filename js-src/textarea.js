tinymce.init({
  selector: "textarea",
  plugins: "table, link, lists, hr, image, searchreplace, paste, code",
  relative_urls: false,
  remove_script_host: false,
  paste_as_text: true,
  menubar: "edit insert format table tools",
  removed_menuitems: "fontfamily fontsize",
  toolbar:
    "undo redo | styleselect | bold italic forecolor | bullist numlist | link image | code",
  contextmenu: "link image inserttable | cell row column deletetable",
});
