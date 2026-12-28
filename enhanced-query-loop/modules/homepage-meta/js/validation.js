( function () {
	var textInput = document.getElementById( 'eql_homepage_button_text' );
	var urlInput  = document.getElementById( 'eql_homepage_button_url' );

	if ( ! textInput || ! urlInput ) {
		return;
	}

	function syncState() {
		if ( textInput.value.trim() === '' ) {
			urlInput.disabled = true;
			urlInput.value    = '';
		} else {
			urlInput.disabled = false;
		}
	}

	// Set correct state on page load (handles existing saved values)
	syncState();

	textInput.addEventListener( 'input', syncState );
} )();
