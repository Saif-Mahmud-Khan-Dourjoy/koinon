<?php

global $config, $request,$userdata;
use koinon\controllers\FeedbackController;
use koinon\views\FeedbackView;

if (!defined('koinon_cms')) {
    define('koinon_cms', value: true);
}

$access	= 0;
$rights = 0;
$uid = $userdata['username'] ?? null;
$count = 0;
if (isset($request['db']['login']) && $request['db']['login'] == 'logged_in') {
    $count = 1;
    $_SESSION['login'] = '';
}


$config['js'] .= <<<JS
<script>
  const stars = document.querySelectorAll('#starRating span');
  const ratingInput = document.querySelector('[name="ratingFeedback"]');
  let selectedRating = 0;

  stars.forEach(star => {
    star.addEventListener('click', () => {
      selectedRating = parseInt(star.getAttribute('data-value'));
      ratingInput.value = selectedRating;
      document.getElementById("starRating").classList.remove("error");
      updateStars();
    });
  });

  function updateStars() {
    stars.forEach(star => {
      const value = parseInt(star.getAttribute('data-value'));
      if (value <= selectedRating) {
        star.classList.remove('glyphicon-star-empty');
        star.classList.add('glyphicon-star', 'selected');
      } else {
        star.classList.remove('glyphicon-star', 'selected');
        star.classList.add('glyphicon-star-empty');
      }
    });
  }
</script>
JS;
$config['js'] .= '
<script>
const CURRENT_USER = "'.$uid.'";
const count = '.$count.';
(function () {
  const STORAGE_KEY = "feedbackData";
  const FEEDBACK_THRESHOLD = 1800; 
  const MAX_LOGINS = 3;
  const INTERVAL = 1000;
  const BTN_ID = "feedback-btn";
  const btn = document.getElementById(BTN_ID);
  if (btn) {
      btn.style.display = "none";
      btn.style.width = "auto"
  }
  if (!CURRENT_USER) {
  return;}

  let feedbackData = JSON.parse(localStorage.getItem(STORAGE_KEY) || "{}");

  // Initialize user data
  if (!feedbackData[CURRENT_USER]) {
    feedbackData[CURRENT_USER] = {
      loginCount: 1,
      activeSeconds: 0,
      feedbackGiven: false,
      feedbackGivenAt: null,  
    };
  } else {

    if(count > 0) 
    {

      // Increment login count if user logged in
      feedbackData[CURRENT_USER].loginCount += 1;
      localStorage.setItem(STORAGE_KEY, JSON.stringify(feedbackData));
    }
    
  }

  const userData = feedbackData[CURRENT_USER];
  
  if(isToday(userData.feedbackGivenAt) && !userData.feedbackGiven) {
   var myModal = new bootstrap.Modal(document.getElementById("thanksModel"));
   myModal.show();
   feedbackData[CURRENT_USER].feedbackGiven = true;
   localStorage.setItem(STORAGE_KEY, JSON.stringify(feedbackData));
  }

    function isToday(dateStr) {
      const today = new Date();
      const date = new Date(dateStr);
      return (
        date.getDate() === today.getDate() &&
        date.getMonth() === today.getMonth() &&
        date.getFullYear() === today.getFullYear()
      );
    }

  // Show/hide feedback button
 function showFeedbackIfReady() {
  const gaveFeedbackToday = userData.feedbackGiven && isToday(userData.feedbackGivenAt);

  const shouldShow =
    !gaveFeedbackToday && (
      userData.loginCount > MAX_LOGINS ||
      userData.activeSeconds >= FEEDBACK_THRESHOLD
    );

  if (btn) btn.style.display = shouldShow ? "inline-block" : "none";
}

  // Track active time
  let intervalId = null;

  function startTracking() {
    if (intervalId) return;
    intervalId = setInterval(() => {
      if (document.visibilityState === "visible") {
        userData.activeSeconds += 1;
        localStorage.setItem(STORAGE_KEY, JSON.stringify(feedbackData));
        showFeedbackIfReady();
      }
    }, INTERVAL);
    if(userData.activeSeconds > FEEDBACK_THRESHOLD) {
      intervalId = null
    }
  }

  function stopTracking() {
    clearInterval(intervalId);
    intervalId = null;
  }

if (userData.activeSeconds <= FEEDBACK_THRESHOLD) {
         if (document.visibilityState === "visible") {
            startTracking();
          } else {
            stopTracking();
          }
          document.addEventListener("visibilitychange", () => {
                if (document.visibilityState === "visible") {
                  startTracking();
                } else {
                  stopTracking();
                }
          });

   } 
    else {
    showFeedbackIfReady();
    }

 const charCount = document.getElementById("charCount");
 const textarea = document.getElementById("feedbackText");
 textarea.addEventListener("input", () => {
  charCount.textContent = `${textarea.value.length} / 500`;
    if (textarea.value.length == 500) {
        textarea.style.border = "1px solid red";
        document.querySelector(".label_text").style.color = "red";
        charCount.style.color = "red";
    } else {
        textarea.style.border = "var(--bs-border-width) solid var(--bs-border-color)";
        document.querySelector(".label_text").style.color = "initial";
        charCount.style.color = "initial";
    }
});

  // Handle feedback modal
  document.addEventListener("DOMContentLoaded", () => {
    const modal = document.getElementById("feedbackModal");
    const form = document.getElementById("feedbackForm");

    if (btn && modal) {
      btn.addEventListener("click", () => {
        modal.style.display = "block";
      });
    }

    if (form) {
      form.addEventListener("submit", function (e) {
        e.preventDefault();
        const rating = document.getElementById("ratingFeedback").value;
        const feedbackText = document.getElementById("feedbackText").value;
        const ratingError = document.querySelector(".error_msg_rating");
        const feedbackError = document.querySelector(".error_msg_feedback");
        const feedbackLabel = document.querySelector(".label_text");
        if (!rating) {
          ratingError.style.display = "table";
          ratingError.style.margin = " -20px auto 9px auto";
          document.getElementById("starRating").classList.add("error"); 

        } else {
          ratingError.style.display = "none";
          document.getElementById("starRating").classList.remove("error");
        }
        if (!feedbackText) {
          feedbackError.style.display = "block";
            document.getElementById("feedbackText").style.border = "1px solid red";
            feedbackLabel.style.color = "red";
        } else {
        
          
          feedbackError.style.display = "none";
          feedbackError.style.border = "initial";
        }
         // 2. Strip HTML
          const cleanMessage = feedbackText.replace(/<\/?[^>]+(>|$)/g, "");
          feedbackText.value = cleanMessage; 
        if (!rating || !feedbackText || /http|www\.|@/i.test(cleanMessage)) {
          return; // Prevent submission if validation fails
        } else {
              //  Mark feedback given and timestamp
            
            userData.feedbackGivenAt = new Date().toISOString();
    
            localStorage.setItem(STORAGE_KEY, JSON.stringify(feedbackData));
    
            // Hide the button after submission
            document.getElementById("feedback-btn").style.display = "none";
           
            this.submit();
        }
         
      });
    }
  });
})();

</script>
';



$view = new FeedbackView();
$controller = new FeedbackController($view);

// Show the form
$controller->index();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_id']) && $_POST['form_id'] === 'feedback_form') {
    // handle feedback submission
    $controller->submit();

}
