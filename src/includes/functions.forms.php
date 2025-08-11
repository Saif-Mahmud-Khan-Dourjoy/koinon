<?php

class Form
{
    public static string $default_size_label = 'col-md-3';
    public static string $default_offset_size_label = 'offset-md-3';
    public static string $default_size_input = 'col-md-6';

    public function initialize($action, $mode, $method = null, $myEncType = null)
    {
        $myMethod = $method != null ? $method : 'post';
        $encType = $myEncType != null ? ' enctype="'.$myEncType.'"' : '';
        $retVal = '<form method="' . $myMethod . '" class="row align-items-center justify-center" action="' . $action . '"' . $encType . '>';
        if ($method != 'get') {
            $retVal .= '<input type="hidden" name="'.$mode.'" value="true" />';
        }
        $_SESSION['csrf_token'] = gen_code(50);
        $retVal .= '<input type="hidden" name="csrf_token" value="'.$_SESSION['csrf_token'].'">';

        echo $retVal;
        return $this;
    }

    public function transact($action, $abort = null, $abort_pre = null, $button_alt = null, $button_alt_vars = null, $custom_button_url = null, $custom_button_vars = null, $button_class_transact_custom = null, $button_glyphicon_transact_custom = null, $button_class_alt_custom = null, $button_alt_glyphicon_custom = null, $action_button_id = null): void
    {
        $abort_lang = $abort_pre ?? vars('abort');
        $button_alt_lang = $button_alt_vars ?? vars('reject');

        $button_class_transact = $button_class_transact_custom ?? "btn-primary mb-1";
        $button_glyphicon_transact = $button_glyphicon_transact_custom ?? '';
        $button_class_alt = $button_class_alt_custom ?? "btn-secondary mb-1";
        $button_alt_glyphicon = $button_alt_glyphicon_custom ?? '';
        $button_class_transact_2 = $button_class_transact_custom ?? "btn-danger mb-1";

        $retval = '<div class="row mb-3"><div class="'.Form::$default_offset_size_label.' '.Form::$default_size_input.'">';

        if ($action == 'Export') {
            $retval .= '<button type="submit" id = "'.$action_button_id.'" class="btn '.$button_class_transact.'"><span class="glyphicon glyphicon-save-file" aria-hidden="true"></span> '.$action.'</button> ';
        } elseif ($action == 'Import') {
            $retval .= '<button type="submit" id = "'.$action_button_id.'" class="btn '.$button_class_transact.'"><span class="glyphicon glyphicon-cloud-download" aria-hidden="true"></span> '.$action.'</button> ';
        } elseif ($action == 'Delete' || $action == 'Löschen') {
            $retval .= '<button type="submit" id = "'.$action_button_id.'" class="btn '.$button_class_transact_2.'"><span aria-hidden="true"></span> '.$action.'</button> ';
        } else {
            $retval .= '<button type="submit" id = "'.$action_button_id.'" class="btn '.$button_class_transact.'"><span class="'.$button_glyphicon_transact.'" aria-hidden="true"></span> '.$action.'</button> ';
        }

        if ($custom_button_url !== null) {
            $retval .= '&nbsp;<button type="button" class="btn btn-info mb-1" onclick="window.location.href=\''.$custom_button_url.'\'"><b>'.vars($custom_button_vars).'</b></button>';
        }
        if ($button_alt !== null) {
            $retval .= '&nbsp;<button type="submit" name="'.$button_alt.'" class="btn '.$button_class_alt.'"><span class="'.$button_alt_glyphicon.'" aria-hidden="true"></span> '.$button_alt_lang.'</button>';
        }
        if ($abort !== null) {
            $retval .= '&nbsp;&nbsp;<button type="button" class="btn btn-secondary mb-1" onclick="window.location.href=\''.$abort.'\'">'.$abort_lang.'</button>';
        }
        $retval .= '</div></div>';
        $retval .= '</form>';

        echo $retval;
    }


    public function input($myTitle, $myValue = null, $myError = null, $mySize = null, $myInputAddon = null, $myHelpText = null, $myOptTitle = null): void
    {
        $size = $mySize != null ? $mySize : Form::$default_size_input;
        $title = $myOptTitle != null ? $myOptTitle : vars($myTitle);
        $retVal = '<div class="row mb-3';
        $retVal .= '">';
        $retVal .= '<label for="'.$myTitle.'" class="'.Form::$default_size_label.' col-form-label text-end">'.$title.'</label>';
        $retVal .= '<div class="'.$size.'">';
        if ($myInputAddon != null) {
            $retVal .= '<div class="input-group">';
        }
        $retVal .= '<input type="text" class="form-control ' . ($myError ? 'is-invalid' : '')  . ' " id="'.$myTitle.'" name="'.$myTitle.'" value="'.$myValue.'" placeholder="'.$title.'" />';
        if ($myInputAddon != null) {
            $retVal .= '<div class="input-group-text">'.$myInputAddon.'</div>';
        }
        if ($myInputAddon != null) {
            $retVal .= '</div>';
        }
        $retVal .= '</div>';
        if ($myHelpText != null) {
            $retVal .= '<div class="col mb-3"><div id="helpBlock" class="form-text">'.$myHelpText.'</div></div>';
        }

        $retVal .= '</div>';

        echo $retVal;
    }

    public function input_date($mytitle = null, $myvalue = null, $myerror = null, $mysize = null, $myinputaddon = null, $myhelptext = null): void
    {
        $size = $mysize != null ? $mysize : 'col-md-3';
        $mytitle = $mytitle != null ? $mytitle : 'datepicker';
        $retval = '<div class="row mb-3';
        $retval .= '">';
        $retval .= '<label for="'.$mytitle.'" class="'.Form::$default_size_label.' col-form-label text-end">'.vars($mytitle).'</label>';
        $retval .= '<div class="'.$size.'">';
        if ($myinputaddon != null) {
            $retval .= '<div class="input-group">';
        }
        $retval .= '<input type="text" class="form-control ' . ($myerror ? 'is-invalid' : '')  . ' datepicker" id="'.$mytitle.'" name="'.$mytitle.'" value="'.$myvalue.'" placeholder="DD.MM.YYYY" />';
        if ($myinputaddon != null) {
            $retval .= '<div class="input-group-text">'.$myinputaddon.'</div>';
        }
        if ($myinputaddon != null) {
            $retval .= '</div>';
        }
        $retval .= '</div>';
        if ($myhelptext != null) {
            $retval .= '<div class="col mb-3"><div id="helpBlock" class="form-text">'.$myhelptext.'</div></div>';
        }
        $retval .= '</div>';
        echo $retval;
    }

    public function input_time($mytitle = null, $myvalue = null, $myerror = null, $mysize = null, $myinputaddon = null, $myhelptext = null): void
    {
        $size = $mysize != null ? $mysize : 'col-md-3';
        $mytitle = $mytitle != null ? $mytitle : 'timepicker';
        $retval = '<div class="row mb-3';
        $retval .= '">';
        $retval .= '<label for="'.$mytitle.'" class="'.Form::$default_size_label.' col-form-label text-end">'.vars($mytitle).'</label>';
        $retval .= '<div class="'.$size.'">';
        if ($myinputaddon != null) {
            $retval .= '<div class="input-group">';
        }
        $retval .= '<input type="text" class="form-control ' . ($myerror ? 'is-invalid' : '')  . ' timepicker" id="'.$mytitle.'" name="'.$mytitle.'" value="'.$myvalue.'" placeholder="HH:II" />';
        if ($myinputaddon != null) {
            $retval .= '<div class="input-group-text">'.$myinputaddon.'</div>';
        }
        if ($myinputaddon != null) {
            $retval .= '</div>';
        }
        $retval .= '</div>';
        if ($myhelptext != null) {
            $retval .= '<div class="col mb-3"><div id="helpBlock" class="form-text">'.$myhelptext.'</div></div>';
        }
        $retval .= '</div>';

        echo $retval;
    }

    public function input_hidden($mytitle, $myvalue): void
    {
        echo '<input type="hidden" name="'.$mytitle.'" value="'.$myvalue.'" />';
    }

    public function input_fixed($mytitle, $myvalue, $myname = null, $myplaceholder = null, $myhelptext = null, $email = false, $url_text = null): void
    {
        $myname ??= $mytitle;
        $myplaceholder ??= $myvalue;
        echo '<div class="row mb-3"><label class="'.Form::$default_size_label.' col-form-label text-end">'.vars($mytitle).'</label>';
        echo '<div class="col d-flex align-items-center">';
        echo '<div class="'.Form::$default_size_input.'">';

        if ($email) {
            echo '<a href="mailto:'.$myvalue.'" target="_blank" class="form-control-plaintext mb-0">'.$myplaceholder.'</a>';
        } else {
            if ($url_text != null) {
                echo '<a href="'.$myvalue.'" target="_blank" class="form-control-plaintext mb-0">'.$url_text.'</a>';
            } else {
                echo '<div class="form-control-plaintext mb-0 text-break">'.$myplaceholder.'</div>';
            }
        }
        echo '</div>';
        if ($myhelptext != null) {
            echo '<div class="ms-2">';
            echo '<div id="helpBlock" class="form-text">'.$myhelptext.'</div>';
            echo '</div>';
        }
        echo '</div>';
        echo '</div>';
        echo '<input type="hidden" name="'.$myname.'" value="'.$myvalue.'" />';
    }

    public function input_double($mytitle, $myname1, $myname2, $myvalue1 = null, $myvalue2 = null, $myerror = null, $mysize1 = null, $mysize2 = null, $myhelptext = null): void
    {
        $size1 = $mysize1 != null ? $mysize1 : 'col-md-5';
        $size2 = $mysize2 != null ? $mysize2 : 'col-md-4';

        $retval = '<div class="row mb-3';
        $retval .= '">';
        $retval .= '<label for="'.$mytitle.'" class="'.Form::$default_size_label.' col-form-label text-end">'.vars($mytitle).'</label>';
        $retval .= '<div class="'.$size1.'">';
        $retval .= '<input type="text" class="form-control ' . ($myerror ? 'is-invalid' : '')  . '" name="'.$myname1.'" value="'.$myvalue1.'" placeholder="'.vars($myname1).'" />';
        $retval .= '</div>';
        $retval .= '<div class="'.$size2.'">';
        $retval .= '<input type="text" class="form-control ' . ($myerror ? 'is-invalid' : '')  . '" name="'.$myname2.'" value="'.$myvalue2.'" placeholder="'.vars($myname2).'" />';
        $retval .= '</div>';
        if ($myhelptext != null) {
            $retval .= '<div class="col mb-3"><div id="helpBlock" class="form-text">'.$myhelptext.'</div></div>';
        }
        $retval .= '</div>';

        echo $retval;
    }

    public function input_triple($mytitle, $myname, $myname1, $myname2, $myvalue = null, $myvalue1 = null, $myvalue2 = null, $myerror = null, $mysize = null, $mysize1 = null, $mysize2 = null, $myhelptext = null): void
    {
        $size1 = $mysize != null ? $mysize : 'col-md-3';
        $size2 = $mysize1 != null ? $mysize1 : 'col-md-3';
        $size3 = $mysize2 != null ? $mysize2 : 'col-md-3';

        $retval = '<div class="row mb-3';
        $retval .= '">';
        $retval .= '<label for="'.$mytitle.'" class="'.Form::$default_size_label.' col-form-label text-end">'.vars($mytitle).'</label>';
        $retval .= '<div class="'.$size1.'">';
        $retval .= '<input type="text" class="form-control ' . ($myerror ? 'is-invalid' : '')  . '" name="'.$myname.'" value="'.$myvalue.'" placeholder="'.vars($myname).'" />';
        $retval .= '</div>';
        $retval .= '<div class="'.$size2.'">';
        $retval .= '<input type="text" class="form-control ' . ($myerror ? 'is-invalid' : '')  . '" name="'.$myname1.'" value="'.$myvalue1.'" placeholder="'.vars($myname1).'" />';
        $retval .= '</div>';
        $retval .= '<div class="'.$size3.'">';
        $retval .= '<input type="text" class="form-control ' . ($myerror ? 'is-invalid' : '')  . '" name="'.$myname2.'" value="'.$myvalue2.'" placeholder="'.vars($myname2).'" />';
        $retval .= '</div>';
        if ($myhelptext != null) {
            $retval .= '<div class="col mb-3"><div id="helpBlock" class="form-text">'.$myhelptext.'</div></div>';
        }
        $retval .= '</div>';

        echo $retval;
    }

    public function select($mytitle, $myoptions, $myvalue = null, $myerror = null, $mysize = null, $myhelptext = null, $myopttitle = null, $onchange = null, $searchbar = false): void
    {
        global $config;
        global $url;

        $js_datalist = '    <link href="'.$url.'css/select2.min.css" rel="stylesheet" />
                            <link href="'.$url.'css/select2-bootstrap.css" rel="stylesheet" />
                            <script src="'.$url.'js/select2.min.js"></script>
                            <script> $(document).ready(function() {
                                $(".select_searchable").select2();
                                theme: "bootstrap"
                                });
                                </script>';

        $size = $mysize != null ? $mysize : Form::$default_size_input;
        $title = $myopttitle != null ? $myopttitle : vars($mytitle);

        $retval = '';
        $searchbar_class = ($searchbar == true) ? 'select_searchable' : '';

        $retval .= '<div class="row mb-3';
        $retval .= '">';
        $retval .= '<label for="'.$mytitle.'" class="'.Form::$default_size_label.' col-form-label text-end">'.$title.'</label>';
        $retval .= '<div class="'.$size.'">';
        $retval .= '<select name="'.$mytitle.'" id="'.$mytitle.'" class="form-control form-select ' . ($myerror ? 'is-invalid' : '')  . ''.$searchbar_class.'" '.$onchange.'>';
        foreach ($myoptions as $id => $val) {
            $retval .= '<option value="'.$id.'"';
            if ($myvalue == $id) {
                $retval .= ' selected';
            }
            $retval .= '>'.$val.'</option>';
        }
        $retval .= '</select></div>';
        if ($myhelptext != null) {
            $retval .= '<div class="col mb-3"><div id="helpBlock" class="form-text">'.$myhelptext.'</div></div>';
        }
        if ($searchbar) {
            if (empty($config['js'])) {
                $config['js'] = $js_datalist;
            } else {
                $config['js'] .= $js_datalist;
            }
        }
        $retval .= '</div>';

        echo $retval;
    }

    public function checkbox($mytitle, $myoptions, $myvalue = null, $myerror = null, $mysize = null, $myhelptext = null, $display_title = null, $check_all = false): void
    {
        $size = $mysize != null ? $mysize : Form::$default_size_input;
        $retval = '<div class="row mb-3 align-items-center';
        $retval .= '">';
        $retval .= '<label for="'.$mytitle.'" class="'.Form::$default_size_label.' col-form-label text-end is-invalid">'.($display_title ?? vars($mytitle));
        if ($check_all) {
            $retval .= '<br/><button class="btn-primary" type="button" onclick="
                let checkboxes = document.querySelectorAll(\'[name=\\\'' . $mytitle . '[]\\\']\');
                let allChecked = [...checkboxes].every(chk => chk.checked);
                checkboxes.forEach(chk => chk.checked = !allChecked);
            ">' . vars('select_all') . '</button>';
        }
        $retval .= '</label>';
        $retval .= '<div class="'.$size.'">';
        foreach ($myoptions as $id => $val) {
            $retval .= '<div class="form-check"><input class="form-check-input ' . ($myerror ? 'is-invalid' : '')  . '" name="'.$mytitle.'[]" type="checkbox" value="'.$id.'" id="'.$mytitle.'_'.$id.'"';
            if ($myvalue == null) {
                $myvalue = [];
            }
            if (in_array($id, $myvalue)) {
                $retval .= ' checked';
            }
            $retval .= '><label class="form-check-label" for="'.$mytitle.'_'.$id.'">'.$val.'</label></div>';
        }
        $retval .= '</div>';
        if ($myhelptext != null) {
            $retval .= '<div class="col mb-3"><div id="helpBlock" class="form-text">'.$myhelptext.'</div></div>';
        }
        $retval .= '</div>';

        echo $retval;
    }

    public function checkbox_hidden($mytitle, $myoptions, $myvalue = null, $myerror = null, $mysize = null, $myhelptext = null): void
    {
        $size = $mysize != null ? $mysize : Form::$default_size_input;
        $retval = '<div class="row mb-3 ';
        $retval .= '">';
        $retval .= '<label for="'.$mytitle.'" class="'.Form::$default_size_label.' col-form-label text-end" style="display:none">'.vars($mytitle).'</label>';
        $retval .= '<div class="'.$size.'">';
        foreach ($myoptions as $id => $val) {
            $retval .= '<div class="form-check" style="display:none"><input class="form-check-input ' . ($myerror ? 'is-invalid' : '')  . '" name="'.$mytitle.'[]" type="checkbox" value="'.$id.'" id="'.$mytitle.'_'.$id.'"';
            if ($myvalue == null) {
                $myvalue = [];
            }
            if (in_array($id, $myvalue)) {
                $retval .= ' checked';
            }
            $retval .= '><label class="form-check-label" for="'.$mytitle.'_'.$id.'">'.$val.'</label></div>';
        }
        $retval .= '</div>';
        if ($myhelptext != null) {
            $retval .= '<div class="col mb-3"><div id="helpBlock" class="form-text">'.$myhelptext.'</div></div>';
        }
        $retval .= '</div>';

        echo $retval;
    }

    public function textarea($mytitle, $myvalue = null, $myerror = null, $mysize = null, $myrows = null, $myinputaddon = null, $myhelptext = null, $myopttitle = null): void
    {
        $size = $mysize != null ? $mysize : Form::$default_size_input;
        $rows = $myrows != null ? $myrows : 3;
        $inputgroup = $myinputaddon != null ? 'input-group ' : '';
        $inputgroup_style = $myinputaddon != null ? 'style="padding-left: 15px; width: 65%; "' : '';
        $title = $myopttitle != null ? $myopttitle : vars($mytitle);
        $retval = '<div class="row mb-3';
        $retval .= '">';
        $retval .= '<label for="'.$mytitle.'" class="'.Form::$default_size_label.' col-form-label text-end">'.$title.'</label>';
        $retval .= '<div class="'.$inputgroup.$size.'" '.$inputgroup_style.'>';
        $retval .= '<textarea class="form-control ' . ($myerror ? 'is-invalid' : '')  . '" id="'.$mytitle.'" name="'.$mytitle.'" placeholder="'.$title.'" rows="'.$rows.'">';
        $retval .= $myvalue;
        $retval .= '</textarea>';
        $retval .= '</div>';
        if ($myhelptext != null) {
            $retval .= '<div class="col mb-3"><div id="helpBlock" class="form-text">'.$myhelptext.'</div></div>';
        }
        $retval .= '</div>';

        echo $retval;
    }

    public function radio($mytitle, $myoptions, $myvalue = null, $myerror = null, $mysize = null, $myhelptext = null, $myopttitle = null): void
    {
        $size = $mysize != null ? $mysize : Form::$default_size_input;
        $title = $myopttitle != null ? $myopttitle : vars($mytitle);

        $retval = '<div class="row mb-3';
        $retval .= '">';
        $retval .= '<label for="'.$mytitle.'" class="'.Form::$default_size_label.' col-form-label text-end">'.$title.'</label>';
        $retval .= '<div class="'.$size.'">';
        foreach ($myoptions as $id => $val) {
            $retval .= '<div class="form-check"><input class="form-check-input ' . ($myerror ? 'is-invalid' : '')  . '" name="'.$mytitle.'" type="radio" value="'.$id.'" id="'.$mytitle.'_'.$id.'"';
            if ($id == $myvalue) {
                $retval .= ' checked';
            }
            $retval .= '><label class="form-check-label" for="'.$mytitle.'_'.$id.'">'.$val.'</label></div>';
        }
        $retval .= '</div>';
        if ($myhelptext != null) {
            $retval .= '<div class="col mb-3"><div id="helpBlock" class="form-text">'.$myhelptext.'</div></div>';
        }
        $retval .= '</div>';

        echo $retval;
    }

    public function select_double($mytitle1, $mytitle2, $myoptions1, $myoptions2, $myvalue1 = null, $myvalue2 = null, $myerror = null, $mysize1 = null, $mysize2 = null, $myopttitle = null): void
    {
        $size1 = $mysize1 != null ? $mysize1 : Form::$default_size_label;
        $size2 = $mysize2 != null ? $mysize2 : Form::$default_size_label;
        $title = $myopttitle != null ? $myopttitle : vars($mytitle1);
        $retval = '<div class="row mb-3';
        $retval .= '">';
        $retval .= '<label for="'.$mytitle1.'" class="'.Form::$default_size_label.' col-form-label text-end">'.$title.'</label>';
        $retval .= '<div class="'.$size1.'">';
        $retval .= '<select name="'.$mytitle1.'" id="'.$mytitle1.'" class="form-control form-select ' . ($myerror ? 'is-invalid' : '')  . ' ' .$size1.'">';
        foreach ($myoptions1 as $id => $val) {
            $retval .= '<option value="'.$id.'"';
            if ($myvalue1 == $id) {
                $retval .= ' selected';
            }
            $retval .= '>'.$val.'</option>';
        }
        $retval .= '</select></div>';
        $retval .= '<div class="'.$size2.'">';
        $retval .= '<select name="'.$mytitle2.'" id="'.$mytitle2.'" class="form-control form-select ' . ($myerror ? 'is-invalid' : '')  . ' '.$size2.'">';
        foreach ($myoptions2 as $id => $val) {
            $retval .= '<option value="'.$id.'"';
            if ($myvalue2 == $id) {
                $retval .= ' selected';
            }
            $retval .= '>'.$val.'</option>';
        }
        $retval .= '</select></div>';
        $retval .= '</div>';

        echo $retval;
    }

    public function select_checkbox($mytitle1, $myoptions1, $myvalue1 = null, $myerror = null, $mysize1 = null, $myopttitle = null, $checkbox_title = null, $checkbox_id = null): void
    {
        $title = $myopttitle != null ? $myopttitle : vars($mytitle1);

        $return_value = '<tr>';

        // Checkbox Column
        $return_value .= '<td>';
        $return_value .= '<div class="form-check">';
        $return_value .= '<input class="form-check-input" name="' . $checkbox_title . '[]" id="' . $checkbox_title . '" type="checkbox" value="' . $checkbox_id . '" checked>';
        $return_value .= '</div>';
        $return_value .= '</td>';

        // Title Column
        $return_value .= '<td>' . $title . '</td>';

        // Select Column
        $return_value .= '<td>';
        $return_value .= '<select name="' . $mytitle1 . '" id="' . $mytitle1 . '" class="form-select">';

        foreach ($myoptions1 as $id => $val) {
            $return_value .= '<option value="' . $id . '"';
            if ($myvalue1 == $id) {
                $return_value .= ' selected';
            }
            $return_value .= '>' . $val . '</option>';
        }

        $return_value .= '</select>';
        $return_value .= '</td>';

        $return_value .= '</tr>';

        echo $return_value;
    }


    public function file($mytitle, $myhelp = null, $myerror = null, $alt_title = null, $filetype = null): void
    {
        $retval = '<div class="row mb-3';
        $retval .= '">';
        $giventitle = $alt_title != null ? $alt_title : $mytitle;
        $retval .= '<label for="'.$mytitle.'" class="'.Form::$default_size_label.' col-form-label text-end ">'.vars($giventitle).'</label>';
        $retval .= '<div class="'.Form::$default_size_input.'">';
        $retval .= '<input type="file" class="form-control ' . ($myerror ? 'is-invalid' : '')  . '" name="'.$mytitle.'" id="'.$mytitle.'" ';
        if ($filetype != null) {
            $retval .= 'accept="'.$filetype.'"';
        } else {
            $retval .= 'accept="application/pdf"';
        }
        $retval .= '>';
        if ($myhelp != null) {
            $retval .= '<div class="col mb-3"><div id="helpBlock" class="form-text" >'.$myhelp.'</div></div>';
        }
        $retval .= '</div>';
        $retval .= '</div>';

        echo $retval;
    }

    public function switch_round($round, $get_round, $input_text = null): void
    {
        $preselect_option = $input_text != null ? $input_text : vars('preselect_option');
        echo '<div class="row">';
        echo '<form class="row g-3" method="get">';
        echo '<div class="row mb-3">';
        echo '<label for="r" class="col-md-3 col-form-label text-end" style="margin-left: 10px;">'.$preselect_option.':</label>';
        echo '<div class="col-md-4">';
        echo '<select id="r" name="r" class="form-select" onchange="window.location.href=\'?r=\' + this.options[this.selectedIndex].value">';
        foreach ($round as $key => $rname) {
            echo '<option value="'.$key.'"';
            if ($key == $get_round) {
                echo ' selected';
            }
            echo '>'.$rname.'</option>';
        }
        echo '</select>';
        echo '</div>';
        echo '</div>';
        echo '</form>';
        echo '</div>';
    }

    public function select_option($mytitle, $myoptions, $triggerValue, $additionalField, $myvalue = null, $myerror = null, $mysize = null, $myhelptext = null, $myopttitle = null): void
    {
        $size = $mysize != null ? $mysize : Form::$default_size_input;
        $title = $myopttitle != null ? $myopttitle : vars($mytitle);

        $retval = '<div class="row mb-3';
        $retval .= '">';
        $retval .= '<label for="'.$mytitle.'" class="'.Form::$default_size_label.' col-form-label text-end ' . ($myerror ? 'is-invalid' : '')  . '">'.$title.'</label>';
        $retval .= '<div class="'.$size.'">';
        $retval .= '<select name="'.$mytitle.'" id="'.$mytitle.'" class="form-select"';
        if (isset($additionalField['onchange'])) {
            $retval .= ' onchange="'.$additionalField['onchange'].'"';
        }
        $retval .= '>';

        foreach ($myoptions as $id => $val) {
            $retval .= '<option value="'.$id.'"';
            if ($myvalue == $id) {
                $retval .= ' selected';
            }
            $retval .= '>'.$val.'</option>';
        }
        $retval .= '</select>';
        $retval .= '</div>';
        if ($myhelptext != null) {
            $retval .= '<div class="col mb-3"><div id="helpBlock" class="form-text">'.$myhelptext.'</div></div>';
        }
        $retval .= '</div>';

        echo $retval;

        echo '<div id="additional_'.$mytitle.'" style="display: none;">';
        $method = $additionalField['type'];
        if (method_exists($this, $method)) {
            $this->$method($additionalField['name'], $additionalField['value'] ?? null, $additionalField['error'] ?? null, $additionalField['size'] ?? null, $additionalField['helptext'] ?? null, $additionalField['opttitle'] ?? null);
        } else {
            echo "Method $method does not exist in Form class.<br>";
        }
        echo '</div>';
    }

    public function select_date($mytitle, $myvalue = null, $myerror = null, $mysize = null, $myhelptext = null, $myopttitle = null): void
    {
        $size = $mysize != null ? $mysize : Form::$default_size_input;
        $title = $myopttitle != null ? $myopttitle : vars($mytitle);

        $retval = '<div class="row mb-3';
        $retval .= '">';
        $retval .= '<label for="'.$mytitle.'" class="'.Form::$default_size_label.' col-form-label text-end ' . ($myerror ? 'is-invalid' : '')  . '">'.$title.'</label>';
        $retval .= '<div class="'.$size.'">';

        $formattedValue = $myvalue ?? '';
        $retval .= '<input type="date" name="'.$mytitle.'" id="'.$mytitle.'" placeholder="Select '.strtolower((string) $title).'" value="'.$formattedValue.'" class="form-control">';

        $retval .= '</div>';
        if ($myhelptext != null) {
            $retval .= '<div class="col mb-3"><div id="helpBlock" class="form-text">'.$myhelptext.'</div></div>';
        }
        $retval .= '</div>';

        echo $retval;
    }

    public function week($weekInputId, $currentWeeks, $repairWeeks, $mysize = null, $myhelptext = null, $myopttitle = null): void
    {
        $size = $mysize != null ? $mysize : 'col-md-6';
        $title = $myopttitle != null ? $myopttitle : vars('weeks');

        $formattedValue = $currentWeeks ?? $repairWeeks;

        $retval = '<div class="row mb-3';
        if ($repairWeeks) {
            $retval .= ' has-error';
        }
        $retval .= '">';
        $retval .= '<label for="'.$weekInputId.'" class="col-md-3 col-form-label text-end">'.$title.'</label>';
        $retval .= '<div class="'.$size.'">';
        $retval .= '<input type="text" name="'.$weekInputId.'" id="'.$weekInputId.'" placeholder="Week count" value="'.$formattedValue.'" class="form-control" readonly>';
        if ($myhelptext != null) {
            $retval .= '<div class="col mb-3"><div id="helpBlock" class="form-text">'.$myhelptext.'</div></div>';
        }
        $retval .= '</div>';
        $retval .= '<span id="weekFeedback" style="color: red;"></span>';
        $retval .= '</div>';

        echo $retval;
    }
}

/**
 * A simple data structure with two uses:
 * 1. be used as a builder for form fields. Instead of writing e.g.
 * $form->input($name, NULL, NULL, NULL, NULL, $validation),
 * you can write $form->add((new Input($name))->setValidation($validation)).
 *
 * 2. FormField::print is used as a template method. Each type of form field in mostly the same except for the main content,
 * which is called via the virtual method main_content()
 */
class FormField
{
    protected string $title;
    public mixed $value;
    public $checkValue;
    protected string $size;
    protected $asterisk = false;
    protected ?string $inputaddon = null;
    protected ?string $helptext = null;
    protected bool $readOnly = false;
    protected ?array $limitedOptions = null;
    protected $validation = null; // a function (string $data, string $name) -> any
    protected bool|string $required = true;
    protected bool $labelDisabled = false;
    protected ?array $checkOptions = null;


    public function __construct(protected string $name)
    {
        $this->title = vars($this->name);
        $this->value = $_POST[$this->name] ?? '';
        $this->size = Form::$default_size_input;
    }

    public function setTitle($title): static
    {
        $this->title = $title;
        return $this;
    }

    public function setMandatory($mandatory = true): static
    {
        $this->asterisk = $mandatory;
        return $this;
    }

    public function setReadOnly($readOnly = false): static
    {
        $this->readOnly = $readOnly;
        return $this;
    }

    public function setDefaultValue($defaultValue): static
    {
        if ($defaultValue === false) {
            $defaultValue = 0;
        } elseif ($defaultValue === true) {
            $defaultValue = 1;
        }
        $this->value = $_POST[$this->name] ?? $defaultValue;
        return $this;
    }

    public function setDefaultValueCheckBox(array $defaultValues): static
    {
        // Ensure $_POST[$this->name] is always an array, even if a single value is selected
        $this->checkValue = isset($_POST[$this->name])
            ? (array) $_POST[$this->name]
            : $defaultValues;
        return $this;
    }

    public function setSize($size): static
    {
        $this->size = $size;
        return $this;
    }

    public function setInputAddon($addon): static
    {
        $this->inputaddon = $addon;
        return $this;
    }

    /**
     * Validation functions should return an object equivalent to False (e.g. 0 or '') on success,
     * and an object equivalent to True in case of errors (e.g. 1, True, or a string describing the error).
     * (This is similar to return codes in Bash or C).
     *
     * If the validation returns a string evaluating to True (so any string except '' and '0'), this string will be shown
     * to the user as an error message.
     *
     * If the field is not required, but has a validation, it will be considered valid if it is empty or if it passes the validation,
     * but invalid if it is filled but does not pass validation.
     */
    public function setValidation($validation): static
    {
        $this->validation = $validation;
        return $this;
    }

    /**
     * Similarly, you can provide any object equivalent to True to setRequired.
     * If you provide a string, this string will be shown to the user as an error message if they don't fill out the field.
     */
    public function setRequired($required = true): static
    {
        $this->required = $required;
        return $this;
    }

    public function setHelpText($text): static
    {
        $this->helptext = $text;
        return $this;
    }

    public function print($error): void
    {
        echo '<div class="row mb-3">';

        $mandatory = $this->asterisk ? 'required' : '';

        echo '<label for="'.$this->name.'" class="'.Form::$default_size_label.' col-form-label text-end '.$mandatory.'">'.$this->title.'</label>';
        echo '<div class="'.$this->size.'">';
        if ($this->inputaddon != null) {
            if ($this instanceof TextArea) {
                echo '<div class="input-group" style="padding-left: 15px; width: 65%; ">';
            } else {
                echo '<div class="input-group">';
            }
        }

        $invalid_class = $error ? 'is-invalid' : '';

        echo $this->main_content($invalid_class);

        if ($this->inputaddon != null) {
            echo '<div class="input-group-text">'.$this->inputaddon.'</div>';
        }
        if ($error and is_string($error)) {
            echo '<div class="invalid-feedback '.$this->name.'">'.$error.'</div>';
        }
        if ($this->inputaddon != null) {
            echo '</div>';
        }

        echo '</div>';
        if ($this->helptext) {
            echo '<div class="col mb-3"><div id="helpBlock_'.$this->name.'" class="form-text">'.$this->helptext.'</div></div>';
        }
        echo '</div>';
    }

    protected function main_content($invalid_class): string
    {
        $readOnly = $this->readOnly ? 'readonly' : '';
        return '<input type="text" class="form-control '.$invalid_class.'" id="'.$this->name.'" name="'.$this->name.'" value="'.$this->value.'" placeholder="'.$this->title.'" '.$readOnly.'/>';
    }

    // Returns 0 on success and an object equivalent to True (e.g. a string) on failure.
    public function validate(): bool|int|string
    {
        if ($this->value != '') {
            if ($this->limitedOptions and !array_key_exists($this->value, $this->limitedOptions)) {
                return 1;
            } elseif (!is_null($this->validation)) {
                $validation = $this->validation;
                return $validation($this->value, $this->name);
            }
        } else {
            if ($this->required) {
                return $this->required;
            }
        }
        return 0;
    }
}

class DateInput extends FormField
{
    private readonly ?string $onchange;

    public function __construct($name = 'datepicker', $onchange = null)
    {
        parent::__construct($name);
        $this->onchange = $onchange ? 'onchange="'.$onchange.'"' : null;
        $this->size = 'col-md-3';
    }
    // override
    #[\Override]
    protected function main_content($invalid_class): string
    {
        return '<input type="text" class="form-control datepicker '.$invalid_class.'" id="'.$this->name.'" name="'.$this->name.'" value="'.$this->value.'" placeholder="DD.MM.YYYY" ' . $this->onchange . ' />';
    }
    //override
    #[\Override]
    public function validate(): bool|int|string
    {
        if ($this->value != '' and !valid_date($this->value)) {
            return 1;
        } // an invalid date is always wrong, even if it is not required
        //if($this->value != '' and !valid_date($this->value)) $this->value = ''; //alternative implementation: when the date is not required, invalid dates are okay

        return FormField::validate();
    }
}

class TimeInput extends FormField
{
    public function __construct($name = 'timepicker')
    {
        parent::__construct($name);
        $this->size = 'col-md-3';
    }

    #[\Override]
    protected function main_content($invalid_class): string
    {
        return '<input type="text" class="form-control timepicker '.$invalid_class.'" id="'.$this->name.'" name="'.$this->name.'" value="'.$this->value.'" placeholder="HH:II" />';
    }
}

class Time extends FormField
{
    public function __construct($name = 'timepicker')
    {
        parent::__construct($name);
        $this->size = 'col-md-3';
    }

    #[\Override]
    protected function main_content($invalid_class): string
    {
        return '<input type="time" class="form-control timepicker '.$invalid_class.'" id="'.$this->name.'" name="'.$this->name.'" value="'.$this->value.'" />';
    }
}

class Select extends FormField
{
    private readonly ?string $onchange;

    public function __construct($name, $options, private readonly bool $hasNoneOption = false, private readonly bool $searchbar = false, $onchange = null)
    {
        parent::__construct($name);
        $this->limitedOptions = $options;
        if ($this->hasNoneOption) {
            $this->setDefaultValue('');
        }
        $this->onchange = $onchange ? 'onchange="'.$onchange.'"' : null;

        global $config;
        global $url;
        $js_datalist = '    <link href="'.$url.'css/select2.min.css" rel="stylesheet" />
                            <link href="'.$url.'css/select2-bootstrap.css" rel="stylesheet" />
                            <script src="'.$url.'js/select2.min.js"></script>
                            <script> $(document).ready(function() {
                                $(".select_searchable").select2();
                                theme: "bootstrap"
                            });
                                </script>';
        if ($this->searchbar) {
            if (empty($config['js'])) {
                $config['js'] = $js_datalist;
            } else {
                $config['js'] .= $js_datalist;
            }
        }
    }

    #[\Override]
    protected function main_content($invalid_class): string
    {
        $searchbar_class = ($this->searchbar ? 'select_searchable' : '');
        $main_content = '<select name="'.$this->name.'" id="'.$this->name.'" class="form-select '.$searchbar_class.' '.$invalid_class.'" '.$this->onchange.'>';
        $options = $this->limitedOptions;
        if ($this->hasNoneOption) {
            $options[''] = vars('preselect_option');
        }
        foreach ($options as $id => $val) {
            $main_content .= '<option value="'.$id.'"';
            if ($this->value == $id) {
                $main_content .= ' selected';
            }
            $main_content .= '>'.$val.'</option>';
        }
        $main_content .= '</select>';
        return $main_content;
    }
}


class MultipleSelect extends FormField
{
    private readonly ?string $onchange;

    public function __construct($name, $options, private readonly bool $hasNoneOption = false, $onchange = null)
    {
        parent::__construct($name);
        $this->limitedOptions = $options;
        if ($this->hasNoneOption) {
            $this->setDefaultValue('');
        }
        $this->onchange = $onchange ? 'onchange="'.$onchange.'"' : null;
        global $request;
        $this->value = $request['db'][$name] ?? $defaultValue ?? [];
    }

    #[\Override]
    protected function main_content($invalid_class): string
    {
        global $url, $config;
        $main_content = '<select name="'.$this->name.'[]" id="'.$this->name.'[]" '.($this->required ? "required" : "") .'  class="form-select '.$invalid_class.'" '.$this->onchange.'>';
        $options = $this->limitedOptions;
        if ($this->hasNoneOption) {
            $options[''] = vars('preselect_option');
        }
        foreach ($options as $id => $val) {
            $main_content .= '<option value="'.$id.'">'.$val.'</option>';
        }
        $main_content .= '</select>';

        $js_datalist = '    <link href="'.$url.'css/select2.min.css" rel="stylesheet" />
                    <link href="'.$url.'css/select2-bootstrap.css" rel="stylesheet" />
                    <script src="'.$url.'js/select2.min.js"></script>
                    <script> 
                        $(document).ready(function() {
                            const elem = $("[name=\"'.$this->name.'[]\"]")
                            elem.attr("multiple", "multiple");
                            $(elem).select2({
                                placeholder: "'. vars('preselect_option').'"
                             })
                               .val('.json_encode($this->value).').trigger("change")
                            elem.next(".select2-container").find(".selection > .select2-selection").removeClass("form-select"); 
                        });
                    </script>';
        if (empty($config['js'])) {
            $config['js'] = $js_datalist;
        } else {
            $config['js'] .= $js_datalist;
        }
        return $main_content;
    }
    #[\Override]
    public function validate(): bool|int|string
    {
        if ($this->value === '' && $this->required) {
            return $this->required;
        }
        // Multi-select: check if all selected values exist in allowed options
        $invalidValues = array_diff($this->value, array_keys($this->limitedOptions));
        if (!empty($invalidValues)) {
            return 1;
        }
        // Custom validation
        if (!is_null($this->validation)) {
            $validation = $this->validation;
            return $validation($this->value, $this->name);
        }

        return 0;
    }
}


class SelectDouble extends FormField
{
    protected string $name1;
    protected string $name2;
    protected $validation1 = null;
    protected $validation2 = null;
    protected string $size1;
    protected string $size2;

    public function __construct(
        string $name1,
        string $name2,
        protected array  $options1,
        protected array  $options2,
        protected mixed  $default1 = null,
        protected mixed  $default2 = null
    ) {
        parent::__construct($name1 . '_' . $name2);

        $this->name1    = $name1;
        $this->name2    = $name2;

        $this->size1 = 'col-sm-5';
        $this->size2 = 'col-sm-3';
    }

    public function setSizes(string $size1, string $size2): static
    {
        $this->size1 = $size1;
        $this->size2 = $size2;
        return $this;
    }

    public function setValidation1(callable $validation): static
    {
        $this->validation1 = $validation;
        return $this;
    }

    public function setValidation2(callable $validation): static
    {
        $this->validation2 = $validation;
        return $this;
    }


    #[\Override]
    public function validate(): bool|int|string
    {
        $value1 = $_POST[$this->name1] ?? $this->default1;
        $value2 = $_POST[$this->name2] ?? $this->default2;

        if ($this->validation1) {
            $error1 = call_user_func($this->validation1, $value1, $this->name1);
            if ($error1) {
                return $error1;
            }
        }
        if ($this->validation2) {
            $error2 = call_user_func($this->validation2, $value2, $this->name2);
            if ($error2) {
                return $error2;
            }
        }
        return 0;
    }

    protected function renderSelects(string $invalid_class): string
    {
        $val1 = $_POST[$this->name1] ?? $this->default1;
        $val2 = $_POST[$this->name2] ?? $this->default2;

        $html  = '<div class="' . $this->size1 . '">';
        $html .= '<select name="' . $this->name1 . '" id="' . $this->name1 . '" class="form-control form-select ' . $invalid_class . '">';
        foreach ($this->options1 as $key => $label) {
            $selected = ($key == $val1) ? ' selected' : '';
            $html .= '<option value="' . htmlspecialchars($key) . '"' . $selected . '>'
                . htmlspecialchars((string) $label)
                . '</option>';
        }
        $html .= '</select></div>';

        $html .= '<div class="' . $this->size2 . '">';
        $html .= '<select name="' . $this->name2 . '" id="' . $this->name2 . '" class="form-control form-select ' . $invalid_class . '">';
        foreach ($this->options2 as $key => $label) {
            $selected = ($key == $val2) ? ' selected' : '';
            $html .= '<option value="' . htmlspecialchars($key) . '"' . $selected . '>'
                . htmlspecialchars((string) $label)
                . '</option>';
        }
        $html .= '</select></div>';

        return $html;
    }

    #[\Override]
    public function print($error): void
    {
        echo '<div class="row mb-3">';
        echo '<label class="' . Form::$default_size_label . ' col-form-label text-end">';
        echo $this->title;
        echo '</label>';

        echo $this->renderSelects($error ? 'is-invalid' : '');

        if ($error && is_string($error)) {
            echo '<div class="invalid-feedback d-block">' . htmlspecialchars($error) . '</div>';
        }

        echo '</div>';
    }
}

// used when required field is optinal
// use with setValidation which will check only with  logicprovided independednt of setRequred value
//ex: $la->add( new InputValidation('name')->setValidation($fun));
class InputValidation extends FormField
{
    public function __construct($name)
    {
        parent::__construct($name);
    }
    #[\Override]
    public function validate(): bool|int|string
    {
        if (!is_null($this->validation)) {
            $validation = $this->validation;
            return $validation($this->value);
        } else {
            return 0;
        }
    }
}
class Checkbox extends FormField
{
    public function __construct($name, $options, private readonly bool $showLabel = true)
    {
        parent::__construct($name);
        $this->checkOptions = $options;
    }

    #[\Override]
    public function validate(): bool|int|string
    {
        if (!is_null($this->validation) && is_callable($this->validation)) {
            $validation = $this->validation;
            return $validation($this->value);
        }
        return 0; // Return 0 if no validation is provided
    }

    #[\Override]
    public function print($error): void
    {
        echo '<div class="row mb-3">';

        if ($this->showLabel) {
            echo '<label for="'.$this->name.'" class="'.Form::$default_size_label.' col-form-label text-end">'.$this->title.'</label>';
        }

        echo '<div class="'.$this->size.'">';

        $invalid_class = $error ? 'is-invalid' : '';

        echo $this->main_content($invalid_class);

        if ($error and is_string($error)) {
            echo '<div class="invalid-feedback">'.$error.'</div>';
        }

        echo '</div>';
        if ($this->helptext) {
            echo '<div class="col mb-3"><div id="helpBlock" class="form-text">'.$this->helptext.'</div></div>';
        }
        echo '</div>';
    }

    #[\Override]
    protected function main_content($invalid_class): string
    {
        $main_content = '';
        foreach ($this->checkOptions as $id => $val) {
            $main_content .= '<div class="form-check">';
            $main_content .= '<input class="form-check-input '.$invalid_class.'" type="checkbox" name="' . $this->name . '" value="' . $id . '" id="'  . $id . '"';

            if ($id == $this->value) {
                $main_content .= ' checked';
            }

            $main_content .= '>';
            if ($this->showLabel) {
                $main_content .= '<label class="form-check-label" for="' . $this->name . '_' . $id . '">' . $val . '</label>';
            }
            $main_content .= '</div>';
        }
        return $main_content;
    }
}

//PolyForm Multiselect Checkbox
class MultiCheckbox
{
    protected string $title;
    public array $value = [];

    protected string $size;
    protected $asterisk = false;
    protected ?string $helptext = null;
    protected $validation = null; // a function (string $data, string $name) -> any
    protected bool|string $required = true;


    public function __construct(protected string $name, protected ?array $options, private readonly bool $showLabel = true)
    {
        $this->title = vars($this->name);
        $this->value = $_POST[$this->name] ?? [];
        $this->size = Form::$default_size_input;
    }

    public function setTitle($title): static
    {
        $this->title = $title;
        return $this;
    }

    public function setMandatory($mandatory = true): static
    {
        $this->asterisk = $mandatory;
        return $this;
    }

    public function setDefaultValue(array $defaultValues): static
    {
        $this->value = isset($_POST[$this->name])
            ? (array) $_POST[$this->name]
            : $defaultValues;
        return $this;
    }

    public function setSize($size): static
    {
        $this->size = $size;
        return $this;
    }


    /**
     * Validation functions should return an object equivalent to False (e.g. 0 or '') on success,
     * and an object equivalent to True in case of errors (e.g. 1, True, or a string describing the error).
     * (This is similar to return codes in Bash or C).
     *
     * If the validation returns a string evaluating to True (so any string except '' and '0'), this string will be shown
     * to the user as an error message.
     *
     * If the field is not required, but has a validation, it will be considered valid if it is empty or if it passes the validation,
     * but invalid if it is filled but does not pass validation.
     */
    public function setValidation($validation): static
    {
        $this->validation = $validation;
        return $this;
    }

    /**
     * Similarly, you can provide any object equivalent to True to setRequired.
     * If you provide a string, this string will be shown to the user as an error message if they don't fill out the field.
     */
    public function setRequired($required = true): static
    {
        $this->required = $required;
        return $this;
    }

    public function setHelpText($text): static
    {
        $this->helptext = $text;
        return $this;
    }

    public function print($error): void
    {
        echo '<div class="row mb-3">';

        if ($this->showLabel) {
            echo '<label for="'.$this->name.'" class="'.Form::$default_size_label.' col-form-label text-end">'.$this->title.'</label>';
        }

        echo '<div class="'.$this->size.'">';

        echo $this->main_content($error);

        echo '</div>';
        if ($this->helptext) {
            echo '<div class="col mb-3"><div id="helpBlock" class="form-text">'.$this->helptext.'</div></div>';
        }
        echo '</div>';
    }

    protected function main_content($error): string
    {
        $invalid_class = $error ? 'is-invalid' : '';
        $main_content = '';
        foreach ($this->options as $id => $val) {
            $main_content .= '<div class="form-check">';
            $main_content .= '<input class="form-check-input '.$invalid_class.'" type="checkbox" name="' . $this->name . '[]" value="' . $id . '" id="' . $this->name . '_' . $id . '"';

            if (in_array($id, $this->value)) {
                $main_content .= ' checked';
            }
            $main_content .= '>';
            if ($this->showLabel) {
                $main_content .= '<label class="form-check-label" for="' . $this->name . '_' . $id . '">' . $val . '</label>';
            }

            if ($id === array_key_last($this->options)) {
                if ($error and is_string($error)) {
                    $main_content .= '<div class="invalid-feedback">'.$error.'</div>';
                }
            }
            $main_content .= '</div>';
        }
        return $main_content;
    }

    // Returns 0 on success and an object equivalent to True (e.g. a string) on failure.
    public function validate(): bool|int|string
    {
        if (!empty($this->value)) {
            if ($this->options) {
                foreach ($this->value as $val) {
                    if (!array_key_exists($val, $this->options)) {
                        return 1;
                    }
                }
            }
            if (!is_null($this->validation)) {
                $validation = $this->validation;
                return $validation($this->value, $this->name);
            }
        } else {
            if ($this->required) {
                return $this->required;
            }
        }
        return 0;
    }
}

//PolyForm PDF file upload

class PdfFileInput extends FormField
{
    private readonly int|null $maxSize;  // Maximum file size in bytes
    private bool $uploaded = false;
    private bool $check_javascript = true;
    private readonly string $sessionDir;  // Directory for session-based storage

    // Constructor accepts the field name, max file size (in MB), and whether to use session
    public function __construct($name, int|null $maxSizeInMB = null, private readonly bool $useSession = false)
    {
        parent::__construct($name);

        $this->maxSize = $maxSizeInMB ? $maxSizeInMB * 1024 * 1024 : null;

        // Always initialize $sessionDir, even if $useSession is false
        $this->sessionDir = $this->useSession ? sys_get_temp_dir() . '/session_uploads' : '';

        if ($this->useSession) {
            if (!is_dir($this->sessionDir)) {
                mkdir($this->sessionDir, 0755, true);
            }
        }
    }

    #[\Override]
    protected function main_content($invalid_class): string
    {
        // Retrieve previously uploaded file name if using session
        $uploadedFileName = $this->useSession ? $this->getOriginalFileName() : null;

        // Render the file input for accepting PDFs
        $fileInput = '<input type="file" class="form-control ' . $invalid_class . '" name="' . $this->name . '" id="' . $this->name . '" accept="application/pdf">';

        if ($uploadedFileName) {
            $fileInput .= '<p class="text-info">' . vars('previosly_uploaded') . htmlspecialchars($uploadedFileName) . '</p>';
        }

        return $fileInput;
    }

    public function setUploaded($uploaded = true): static
    {
        $this->uploaded = $uploaded;

        if ($this->useSession && $uploaded && isset($_SESSION['uploaded_files'][$this->name])) {
            $this->uploaded = true;
        }

        return $this;
    }

    public function setCheckJavaScript($check_javascript): static
    {
        $this->check_javascript = $check_javascript;
        return $this;
    }
    private function getUploadErrorMessage($errorCode): string
    {
        $errors = [
            UPLOAD_ERR_INI_SIZE => "The uploaded file exceeds the upload_max_filesize directive in php.ini.",
            UPLOAD_ERR_FORM_SIZE => "The uploaded file exceeds the MAX_FILE_SIZE directive in the HTML form.",
            UPLOAD_ERR_PARTIAL => "The file was only partially uploaded.",
            UPLOAD_ERR_NO_FILE => "No file was uploaded.",
            UPLOAD_ERR_NO_TMP_DIR => "Missing a temporary folder.",
            UPLOAD_ERR_CANT_WRITE => "Failed to write file to disk.",
            UPLOAD_ERR_EXTENSION => "A PHP extension stopped the file upload.",
        ];
        return $errors[$errorCode] ?? "Unknown error ($errorCode).";
    }

    // File validation logic with max size based on the class property
    #[\Override]
    public function validate(): bool|string
    {
        global $config;

        if ($this->useSession && $this->getUploadedFilePath()) {
            $this->uploaded = true;
            return 0; // File is already validated and stored
        }

        if (isset($_FILES[$this->name]) && $_FILES[$this->name]['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES[$this->name];
            $fileType = $file['type'];
            $fileSize = $file['size'];

            // Validate file type and size
            $fileExtension = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
            $allowedMaxSize = $this->maxSize ?? $config['max_filesize'];

            if (
                !in_array($fileType, $config['mime_pdf'])
                || ($fileSize > $allowedMaxSize)
                || !in_array($fileExtension, $config['allowed_extensions'])
            ) {
                return vars('valid_pdf_file');
            }

            $uploadedFile = $file['tmp_name'];
            $fileHandle = fopen($uploadedFile, 'rb');
            $header = fread($fileHandle, 4);
            fclose($fileHandle);

            if (!str_starts_with($header, '%PDF')) {
                return sprintf(vars('error_invalid_pdf'), vars($this->name));
            }

            if ($this->check_javascript) {
                // Read PDF contents as a string
                $contents = file_get_contents($uploadedFile);

                // Improved regex to detect JavaScript inside /OpenAction (avoid false positives)
                if (
                    preg_match('/\/OpenAction\s*<<.*?\/JavaScript/si', $contents) ||
                    preg_match('/\b\/(JavaScript|JS|AA|RichMedia)\b/i', $contents)
                ) {
                    return sprintf(vars('error_malicious_content'), vars($this->name));
                }
            }

            if ($this->useSession) {
                $sessionFilePath = $this->sessionDir . '/' . $this->name . '_' . session_id() . '.pdf';

                if (!move_uploaded_file($uploadedFile, $sessionFilePath)) {
                    return vars('upload_error');
                }

                $_SESSION['uploaded_files'][$this->name] = [
                    'path' => $sessionFilePath,
                    'original_name' => $file['name'],
                ];
            }

            $this->uploaded = true;
            return 0; // File successfully uploaded
        } elseif ($this->required) {
            if ($this->uploaded) {
                return 0; // If file was already uploaded, no need to verify
            }
            return vars('upload_file') . $this->getUploadErrorMessage($_FILES[$this->name]['error'] ?? null);
        }

        return 0; // Success if file is not required
    }

    public function getUploadedFilePath(): ?string
    {
        if ($this->useSession) {
            return $_SESSION['uploaded_files'][$this->name]['path'] ?? null;
        }

        return null;
    }

    public function getOriginalFileName(): ?string
    {
        if ($this->useSession) {
            return $_SESSION['uploaded_files'][$this->name]['original_name'] ?? null;
        }

        return null;
    }
}


class Radio extends FormField
{
    public function __construct($name, $options)
    {
        parent::__construct($name);
        $this->limitedOptions = $options;
    }

    #[\Override]
    protected function main_content($invalid_class): string
    {
        $main_content = '';
        foreach ($this->limitedOptions as $id => $val) {
            $main_content .= '<div class="form-check"><input class="form-check-input '.$invalid_class.'" name="'.$this->name.'" type="radio" value="'.$id.'" id="'.$this->name.'_'.$id.'"';
            if ($id == $this->value) {
                $main_content .= ' checked';
            }
            $main_content .= '><label class="form-check-label" for="'.$this->name.'_'.$id.'">'.$val.'</label></div>';
        }
        return $main_content;
    }
}

class TextArea extends FormField
{
    public function __construct($name, private readonly int $rows = 3)
    {
        parent::__construct($name);
    }

    #[\Override]
    protected function main_content($invalid_class): string
    {
        return '<textarea class="form-control '.$invalid_class.'" id="'.$this->name.'" name="'.$this->name.'" placeholder="'.$this->title.'" rows="'.$this->rows.'">' . $this->value . '</textarea>';
    }
}




/**
 * ! A PolyForm includes templates/top.php and templates/bottom.php, so there should be nothing echo'ed before or after it.
 *
 * In most cases, the other content on the page is printed only when the form is not filled; if the form is filled,
 * no content is shown and the user is redirected.
 *
 * To do this, create the form first, then echo any content, and then start the PolyForm:
 *
 * $form = new PolyForm(); //output buffering starts. templates/top.php is included
 * echo "<h1>Content</h1>"; //will be buffered by PolyForm
 * $form->start(...); //prints <form method=...> - still buffered
 * $form->add(new FormField(...));
 * $form->transact(...); //</form>
 */
class PolyForm extends Form
{
    private string $isFilled;
    private string $shouldBeFilled;
    private string $mode;
    private string $errors;
    private bool $in_iframe;

    public function __construct()
    {
        ob_start(); //From now on, save output into a buffer instead of printing it.
    }

    //$method is there just for signature compatibility with Form. All PolyForms use 'post'
    #[\Override]
    public function initialize($action, $mode = 'apply', $method = 'post', $myEncType = null, $in_iframe = false)
    {
        global $config;
        $this->shouldBeFilled = isset($_POST[$mode]);
        $this->isFilled = $this->shouldBeFilled;
        $this->mode = $mode;
        $this->errors = '';
        $this->in_iframe = $in_iframe;
        if (!$this->shouldBeFilled) {
            $this->stopBuffering();
        }

        $enctype = $myEncType != null ? ' enctype="' . $myEncType . '"' : '';

        echo '<form method="post" class="row g-3" action="' . $action . '"' . $enctype . '>';
        echo '<input type="hidden" name="' . $mode . '" value="true" />';
        $_SESSION['csrf_token_' . $this->mode] ??= gen_code(50);
        echo '<input type="hidden" name="csrf_token_' . $mode . '" value="' . $_SESSION['csrf_token_' . $this->mode] . '">';
        return $this;
    }

    public function isFilled(): string
    {
        if ($this->isFilled and (!$_POST['csrf_token_' . $this->mode] || $_POST['csrf_token_' . $this->mode] != $_SESSION['csrf_token_' . $this->mode])) {
            // return 405 http status code
            header($_SERVER['SERVER_PROTOCOL'] . ' 405 Method Not Allowed');
            exit;
        }
        return $this->isFilled;
    }

    #[\Override]
    public function transact($action, $abort = null, $abort_pre = null, $button_alt = null, $button_alt_vars = null, $custom_button_url = null, $custom_button_vars = null, $button_class_transact_custom = null, $button_glyphicon_transact_custom = null, $button_class_alt_custom = null, $button_alt_glyphicon_custom = null, $action_button_id = null): void
    {
        global $url;
        global $url_ftp;
        global $url_lang;
        global $url_active;
        global $request;
        global $config;
        global $file_url;
        global $filename;
        global $dir;
        global $subdir;
        global $db;
        global $user_type;
        global $user_lang;
        global $userrights;
        global $userdata;
        global $db;

        if ($this->isFilled) {
            ob_clean(); // Discard the output buffer
        } else {
            $abort_lang = $abort_pre ?? vars('abort');
            $button_alt_lang = $button_alt_vars ?? vars('reject');

            $button_class_transact = $button_class_transact_custom ?? "btn-primary mb-1";
            $button_glyphicon_transact = $button_glyphicon_transact_custom ?? '';
            $button_class_alt = $button_class_alt_custom ?? "btn-secondary mb-1";
            $button_alt_glyphicon = $button_alt_glyphicon_custom ?? '';

            echo '<div class="row mb-3"><div class="' . Form::$default_offset_size_label . ' ' . Form::$default_size_input . '">';

            if ($action == 'Export') {
                echo '<button type="submit" id = "'.$action_button_id.'" class="btn ' . $button_class_transact . '"><span class="glyphicon glyphicon-save-file" aria-hidden="true"></span> ' . $action . '</button> ';
            } elseif ($action == 'Import') {
                echo '<button type="submit" id = "'.$action_button_id.'" class="btn ' . $button_class_transact . '"><span class="glyphicon glyphicon-cloud-download" aria-hidden="true"></span> ' . $action . '</button> ';
            } else {
                echo '<button type="submit" id = "'.$action_button_id.'" class="btn ' . $button_class_transact . '"><span class="' . $button_glyphicon_transact . '" aria-hidden="true"></span> ' . $action . '</button> ';
            }

            if ($abort !== null) {
                echo '<button type="button" class="btn btn-secondary mb-1" onclick="window.location.href=\'' . $abort . '\'">' . $abort_lang . '</button>';
            }
            if ($custom_button_url !== null) {
                echo '&nbsp;<button type="button" class="btn btn-secondary mb-1" onclick="window.location.href=\'' . $custom_button_url . '\'">' . vars($custom_button_vars) . '</button>';
            }
            if ($button_alt !== null) {
                echo '&nbsp;<button type="submit" name="' . $button_alt . '" class="btn ' . $button_class_alt . '"><span class="' . $button_alt_glyphicon . '" aria-hidden="true"></span> ' . $button_alt_lang . '</button>';
            }
            echo '</div></div>';
            echo '</form>';
            if ($this->in_iframe) {
                require_once($url_ftp . 'templates/bottom_iframe.php');
            } else {
                require_once($url_ftp . 'templates/bottom.php');
            }
        }
    }


    private function stopBuffering(): void
    {
        // needed for templates/top.php
        global $url;
        global $url_ftp;
        global $url_lang;
        global $url_active;
        global $request;
        global $config;
        global $filename;
        global $dir;
        global $subdir;
        global $user_type;
        global $user_lang;
        global $userrights;
        global $userdata;
        global $db;

        $print = ob_get_clean();

        if ($this->in_iframe) {
            require_once($url_ftp . 'templates/top_iframe.php'); //templates/top.php is included as late as possible
        } else {
            require_once($url_ftp . 'templates/top.php'); //templates/top.php is included as late as possible
        }
        //so it can take warnings into account
        echo $print;
    }

    public function add($field): void
    {
        global $request;
        $error_msg = false;
        if ($this->shouldBeFilled) {
            $error_msg = $field->validate();
            if ($error_msg and $this->isFilled) {
                $this->isFilled = false;
                $request['sess']['error'] = vars('enter_valid_data');
                $this->stopBuffering();
            }
        }
        $field->print($error_msg);
    }

    public function optional_section(
        $selectName,
        $fields,
        $options = null,
        $mydefaultvalue = null,
        $showOnValue = '1',
        $required = true,
        $validation = null,
        $hasNoneOption = true,
        $mandatory = false,
        $helpText = null,
        $customSize = null
    ): void {
        global $config;

        $options ??= ['1' => vars('yes'), '0' => vars('no')];
        $setSize = $customSize ?? 'col-md-6';
        $optional_section_div_id = 'optional_section_' . $selectName;

        // Normalize to array
        $showOnValue = is_array($showOnValue) ? $showOnValue : [$showOnValue];
        $showValuesStr = implode(',', $showOnValue);

        $onchange = "switchOptionalSection('$optional_section_div_id', this.value, '$showValuesStr')";
        $select = (new Select($selectName, $options, $hasNoneOption, false, $onchange))
            ->setSize($setSize)
            ->setRequired($required)
            ->setMandatory($mandatory);

        if ($validation !== null) {
            $select->setValidation($validation);
        }

        if ($mydefaultvalue !== null) {
            $select->setDefaultValue($mydefaultvalue);
            $select->setHelpText($helpText);
        }

        $currentValue = $select->value;
        $showSection = in_array($currentValue, $showOnValue);

        $this->add($select);

        echo "<div id=\"$optional_section_div_id\">";
        foreach ($fields as $field) {
            if (!$showSection) {
                $field->setRequired(false);
            }
            $this->add($field);
        }

        if (!$showSection) {
            $config['js'] .= "<script>switchOptionalSection('$optional_section_div_id','$currentValue','$showValuesStr');</script>";
        }

        echo "</div>";
    }
    public function optional_checkbox(
        $checkboxName,
        $fields,
        $options = null,
        $mydefaultvalue = null,
        $showOnValue = '1',
        $required = true,
        $validation = null,
        $hasNoneOption = true,
        $mandatory = false,
        $helpText = null,
        $customSize = null
    ): void {
        global $config;

        $options ??= ['1' => vars('yes'), '0' => vars('no')];
        $setSize = $customSize ?? 'col-md-6';
        $optional_section_div_id = 'optional_section_' . $checkboxName;

        $select = (new Checkbox($checkboxName, $options))
            ->setSize($setSize)
            ->setRequired($required)
            ->setMandatory($mandatory);

        if ($validation !== null) {
            $select->setValidation($validation);
        }

        if ($mydefaultvalue !== null) {
            $select->setDefaultValue($mydefaultvalue);
            $select->setHelpText($helpText);
        }

        $currentValue = $select->value;
        $showSection = $currentValue == $showOnValue;

        $this->add($select);

        echo "<div id=\"$optional_section_div_id\">";
        foreach ($fields as $field) {
            if (!$showSection) {
                $field->setRequired(false);
            }
            $this->add($field);
        }

        $config['js'] .= "<script>
$(document).ready(function() {
                $('#{$checkboxName}').on('click', function(e) {
                    let value = '';
                    if ($(e.target).is(':checked')) {
                        value = e.target.value;
                    }
                    switchOptionalCheckboxSection('$optional_section_div_id', value, '$showOnValue')
                })
            });
</script>";

        if (!$showSection) {
            $config['js'] .= "<script>
            switchOptionalCheckboxSection('$optional_section_div_id','$currentValue','$showOnValue');
            </script>";
        }

        echo "</div>";
    }

    public function invalidate_silently(): void
    {
        if ($this->shouldBeFilled and $this->isFilled) {
            $this->isFilled = false;
            $this->stopBuffering();
        }
    }
}

$js_optional_section = '<script>
    function switchOptionalSection(optSectionId, newValue, showOnValue) {
        let mydiv = document.getElementById(optSectionId);
        let showValues = showOnValue.split(",");
        
        if (showValues.includes(newValue)) {
            mydiv.style.display = "";
            for (let formgroup of mydiv.children) {
                formgroup.children[1].firstChild.disabled = false;
              }
        } else if (mydiv.innerHTML != "") {
            mydiv.style.display = "none";
            for (let formgroup of mydiv.children) {
                formgroup.children[1].firstChild.disabled = true;
            }
        }
    }
    function switchOptionalCheckboxSection(optSectionId, newValue, showOnValue) {
        let mydiv = document.getElementById(optSectionId);
        
        if (showOnValue === newValue) {
            mydiv.style.display = "";
            for (let formgroup of mydiv.children) {
                formgroup.children[1].firstChild.disabled = false;
                }
        } else if (mydiv.innerHTML != "") {
            mydiv.style.display = "none";
            for (let formgroup of mydiv.children) {
                formgroup.children[1].firstChild.disabled = true;
            }
        }
    }
</script>';

class CheckboxWithPreSelectedArray extends FormField
{
    public function __construct($name, $options, private readonly bool $showLabel = true)
    {
        parent::__construct($name);
        $this->checkOptions = $options;
    }

    #[\Override]
    public function validate(): bool|int|string
    {
        if (!is_null($this->validation) && is_callable($this->validation)) {
            $validation = $this->validation;
            return $validation($this->value);
        }
        return 0; // Return 0 if no validation is provided
    }

    #[\Override]
    public function print($error): void
    {
        echo '<div class="row mb-3">';

        if ($this->showLabel) {
            echo '<label for="'.$this->name.'" class="'.Form::$default_size_label.' col-form-label text-end">'.$this->title.'</label>';
        }

        echo '<div class="'.$this->size.'">';

        $invalid_class = $error ? 'is-invalid' : '';

        echo $this->main_content($invalid_class);

        if ($error and is_string($error)) {
            echo '<div class="invalid-feedback">'.$error.'</div>';
        }

        echo '</div>';
        if ($this->helptext) {
            echo '<div class="col mb-3"><div id="helpBlock" class="form-text">'.$this->helptext.'</div></div>';
        }
        echo '</div>';
    }

    #[\Override]
    protected function main_content($invalid_class): string
    {
        $main_content = '';
        foreach ($this->checkOptions as $id => $val) {
            $main_content .= '<div class="form-check">';
            $main_content .= '<input class="form-check-input '.$invalid_class.'" type="checkbox" name="' . $this->name . '" value="' . $id . '" id="'  . $id . '"';

            if (in_array($id, $this->checkValue)) {
                $main_content .= ' checked';
            }

            $main_content .= '>';
            if ($this->showLabel) {
                $main_content .= '<label class="form-check-label" for="' . $this->name . '_' . $id . '">' . $val . '</label>';
            }
            $main_content .= '</div>';
        }
        return $main_content;
    }
}

class SelectCheckbox extends FormField
{
    public function __construct(
        string $name,
        private readonly array $options,
        private readonly bool $showLabel = true,
        private readonly ?string $optTitle = null,
        private readonly ?string $checkboxTitle = null,
        private readonly ?string $checkboxId = null
    ) {
        parent::__construct($name);
    }

    #[\Override]
    public function validate(): bool|int|string
    {
        if (!is_null($this->validation)) {
            $validation = $this->validation;
            return $validation($this->value);
        }
        return 0;
    }

    #[\Override]
    public function print($error): void
    {
        echo $this->main_content($error ? 'is-invalid' : '');
    }

    #[\Override]
    protected function main_content($invalid_class): string
    {
        $title = $this->optTitle ?? $this->title;
        $checkboxName = $this->checkboxTitle ?? $this->name.'_checkbox';
        $checkboxId = $this->checkboxId ?? $this->name.'_checkbox';

        $content = '<tr>';

        // Checkbox Column
        $content .= '<td>';
        $content .= '<div class="form-check">';
        $content .= '<input class="form-check-input" name="' . $checkboxName . '[]" id="' . $checkboxId . '" type="checkbox" value="' . $checkboxId . '" checked>';
        $content .= '</div>';
        $content .= '</td>';

        // Title Column
        $content .= '<td>' . $title . '</td>';

        // Select Column
        $content .= '<td>';
        $content .= '<select name="' . $this->name . '" id="' . $this->name . '" class="form-select ' . $invalid_class . '">';

        foreach ($this->options as $id => $val) {
            $content .= '<option value="' . $id . '"';
            if ($this->value == $id) {
                $content .= ' selected';
            }
            $content .= '>' . $val . '</option>';
        }

        $content .= '</select>';
        $content .= '</td>';
        $content .= '</tr>';

        return $content;
    }
}
