import { store, getContext, getElement } from '@wordpress/interactivity';

store( 'pressshot/share-view', {
	actions: {
		*copy() {
			const context = getContext();
			try {
				yield navigator.clipboard.writeText( context.url );
			} catch ( error ) {
				// Clipboard access can be blocked; select the URL in a prompt as a fallback.
				window.prompt( '', context.url );
				return;
			}
			context.copied = true;
			setTimeout( () => {
				context.copied = false;
			}, 2000 );
		},
		// A recording's still sits over its Recording tile; hide a still that fails so the tile shows.
		hidePoster() {
			getElement().ref.hidden = true;
		},
	},
	callbacks: {
		// Catches a still that failed before the script loaded, when its error event has already fired.
		// currentSrc stays empty for a lazy still that hasn't started loading, so that one is left alone.
		checkPoster() {
			const { ref } = getElement();
			if ( ref.currentSrc && ref.complete && 0 === ref.naturalWidth ) {
				ref.hidden = true;
			}
		},
	},
} );
