// Loaded only on pages with a form protected from spam, see partials.captcha-widget
import 'altcha';
import 'altcha/i18n/de';

// no record of pointer and scroll movements - only the paid service uses it
$altcha.defaults.set({ humanInteractionSignature: false });
