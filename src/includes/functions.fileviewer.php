<?php

class FileViewer
{
    public int $id = 1;

    public function __construct(public string $basedir)
    {
    }

    public function showExplorer($myDir = ''): string
    {
        $listDir = $this->listDirectory($myDir);

        $html = '<div class="filemanager" data-fmid="' . $this->id . '">';
        $html .= '<table class="table table-bordered">';
        $html .= '<tr><th>Ordner</th><th id="path_'.$this->id.'">-</th></tr>';
        $html .= '<tr><td style="width:300px;vertical-align: top;">';
        $html .= '<div id="foldertree">';
        foreach ($listDir as $dir) {
            $html .= '<div id="'.$dir.'" class="foldertree_element"><a style="cursor: pointer;"><span class="folder_open" data-url="'.$dir.'" data-fmid="'.$this->id.'"><span class="glyphicon glyphicon-menu-right" aria-hidden="true"></span></span> <span class="folder_show_content" data-fmid="'.$this->id.'" data-url="'.$dir.'" data-foldername="'.$dir.'"><span class="glyphicon glyphicon-folder-close" aria-hidden="true"></span> '.$dir.'</span></a></div>';
            $html .= '<div id="explorer_'.$dir.'_'.$this->id.'"></div>';
        }
        $html .= '</div>';
        $html .= '</td>';
        $html .= '<td style="vertical-align: top;padding:0 0 20px 0;">';
        $html .= '<div id="filemanager_content_'.$this->id.'"></div>';
        $html .= '</td></tr>';
        $html .= '</table>';
        $html .= '</div>';

        return $html;
    }

    public function listDirectory($path = ''): array
    {
        $dirs = [];
        $myPath = str_replace('.', '', $path);
        $myPath = realpath($this->basedir.$myPath);
        if ($handle = opendir($myPath)) {
            while (false !== ($file = readdir($handle))) {
                if ($file != "." and $file != ".." and is_dir($myPath.'/'.$file)) {
                    $dirs[] = $file;
                }
            }
            closedir($handle);
        }
        sort($dirs);
        return $dirs;
    }

    public function fileExists($myFile): bool
    {
        $return = false;
        if (is_file($this->basedir.$myFile)) {
            $return = true;
        }
        return $return;
    }

    public function parseJS(): string
    {
        global $url;
        return '<script>
                $(document).ready(function(){
                    var fm = $(".filemanager");
                    fm.on("click",".folder_open",function(){
                        var myfolder = $(this).attr("data-url");
                        var id = $(this).attr("data-fmid");
                        $(this).attr("class", "folder_close");
                        $(this).html(\'<span class="glyphicon glyphicon-menu-down" aria-hidden="true"></span>\');
                        $.ajax({url: "'.$url.'src/fileviewer.php?update_folders="+myfolder+"&fmid="+id, success: function(result){
                            $("#explorer_"+myfolder+"_"+id).html(result);
                        }});
                    });
                    
                    fm.on("click",".folder_show_content",function(){
                        var myfolder = $(this).attr("data-url");
                        var foldername = $(this).attr("data-foldername");
                        var foldername_dec = decodeURI(foldername);
                        var id = $(this).attr("data-fmid");
                        $(".folder_show_content").css("font-weight","Normal");
                        $(this).css("font-weight","Bold");
                        $(this).html(\'<span class="glyphicon glyphicon-folder-open" aria-hidden="true"></span> \'+foldername_dec);
                        $.ajax({url: "'.$url.'src/fileviewer.php?show_folder="+myfolder, success: function(result){
                            $("#filemanager_content_"+id).html(result);
                        }});
                        $.ajax({url: "'.$url.'src/fileviewer.php?update_path="+myfolder, success: function(result){
                            $("#path_"+id).html(result);
                        }});
                    });
                    
                    fm.on("click",".folder_close",function(){
                        var myfolder = $(this).attr("data-url");
                        $(this).attr("class", "folder_open");
                        var id = $(this).attr("data-fmid");
                        $(this).html(\'<span class="glyphicon glyphicon-menu-right" aria-hidden="true"></span>\');
                        $("#explorer_"+myfolder+"_"+id).empty();
                    });
                })
                
                function CopyToClipboard(myData) {
                  navigator.clipboard.writeText(myData);
                  alert("Kopiert: " + myData);
                }
                </script>';
    }
}
