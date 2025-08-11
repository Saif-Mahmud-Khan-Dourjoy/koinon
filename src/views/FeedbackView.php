<?php

namespace koinon\views;

class FeedbackView
{
    public function renderFeedbackForm(string $current_file): void
    {
        $placeHolder = vars('feedback_placeholder');
        $title = vars('feedback_title');
        $ratingTitle = vars('feedback_rating_title');
        $clsBtn = vars('cancel');
        $submitBtn = vars('send');
        $validRating = vars('valid_rating');
        $validFeedback = vars('valid_feedback');
        $feedbackLabel = vars('feedback_label');

        echo '
      <!-- Feedback Button -->
                <button id="feedback-btn" class="btn btn-primary " data-bs-toggle="modal" data-bs-target="#feedbackModal">
                    💬 Feedback?
                </button>
         
            <div class="modal fade" id="thanksModel" tabindex="-1" aria-labelledby="thanksModelLabel" aria-hidden="true">
              <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content rounded-4 shadow-lg">
            
                  <div class="modal-header modal-header-thanks border-0 justify-content-center position-relative">
                    <h5 class="modal-title fw-semibold text-success text-center w-100" id="thanksModelLabel">
                     '.vars('feedback_success').'
                    </h5>
                    <button type="button" class="btn-close btn-close-thanks" data-bs-dismiss="modal" aria-label="Close"></button>
                  </div>
            
                  <div class="modal-body text-center py-4">
                    <i class="bi bi-check-circle-fill text-success display-4 mb-3"></i>
                    <p class="fs-5 mb-0">'.vars('thanks_feedback').'</p>
                  </div>
            
                </div>
              </div>
            </div>

                <!-- Feedback Modal -->
                <div class="modal fade" id="feedbackModal" tabindex="-1" id="feedbackModal" aria-labelledby="feedbackModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                
                            <div class="modal-header border-0">
                                <h5 class="modal-title" id="feedbackModalLabel">'.$title. '</h5>
                            </div>
                
                            <div class="modal-body">
                                <p>'.$ratingTitle.'</p>
                
                                <!-- Star Rating -->
                                <div class="star-rating mb-4 text-center" id="starRating">
                                    <span class="glyphicon glyphicon-star-empty" data-value="1"></span>
                                    <span class="glyphicon glyphicon-star-empty" data-value="2"></span>
                                    <span class="glyphicon glyphicon-star-empty" data-value="3"></span>
                                    <span class="glyphicon glyphicon-star-empty" data-value="4"></span>
                                    <span class="glyphicon glyphicon-star-empty" data-value="5"></span>
                                </div>
                                 <span aria-live="polite" class="error_msg_rating error_msg" for="ratingFeedback">'.$validRating.'</span>
                           <form action="" method="POST" id="feedbackForm" >
                                <input type="hidden" name="referer" value="'. $current_file. '">
                                <input type="hidden" name="form_id" value="feedback_form">
                                <div class="form-floating">                     
                                    <input type="text" name="ratingFeedback" id="ratingFeedback" class="inputRating_hidden" style="height: 0" >                        
                                    <textarea class="form-control feedback_text" maxlength="500" name="feedback" placeholder="'.$placeHolder.'" id="feedbackText" style="height: 200px" ></textarea>
                                    <label for="feedbackText" class="label_text">'.$feedbackLabel.'</label>
                                    <div id="charCount" class="text-end">0 / 500</div>
                                    <span aria-live="polite" class="error_msg_feedback error_msg">'.$validFeedback.'</span>
                              </div>
                              <div class="mt-4 d-flex justify-content-end">
                                <button type="button" class="btn btn-secondary me-2" data-bs-dismiss="modal">'.$clsBtn.'</button>
                                <button type="submit" class="btn btn-primary">'.$submitBtn.'</button>
                              </div>
                            </form>
                
                        </div>
                    </div>
                </div>';
    }
}
