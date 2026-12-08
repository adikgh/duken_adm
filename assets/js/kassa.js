// start jquery
$(document).ready(function() {




    
   // 
	$(document).on('change', '.on_sort_branch', function () {
      var val = $(this).children('option:selected').attr('data-id');
      const url = new URL(window.location);
      url.searchParams.set('branch', val); 
      ajxUrl(this, url);
	})




















}) // end jquery