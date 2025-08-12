<?php

namespace koinon;

class Popup
{
    public function __construct($id, $title = '', $content = '', $footer = '', $size = 'md')
    {
        echo '
            <div id="'.$id.'" class="modal fade" tabindex="-1" aria-hidden="true">
              <div class="modal-dialog modal-'.$size.' modal-dialog-centered">
                <div class="modal-content">
                  <div class="modal-header">
                    <h5 class="modal-title">'.$title.'</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                  </div>
                  <div class="modal-body">
                    '.$content.'
                  </div>
                  <div class="modal-footer">
                    '.$footer.'
                  </div>
                </div>
              </div>
            </div>
            ';
    }

    public function triggerButton($targetId, $label = 'Open', $class = 'btn btn-primary'): string
    {
        return '
            <button type="button" class="'.$class.'" data-bs-toggle="modal" data-bs-target="#'.$targetId.'">
              '.$label.'
            </button>
            ';
    }
}
