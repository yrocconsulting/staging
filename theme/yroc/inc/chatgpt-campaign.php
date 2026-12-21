<?php
/**
 * "Claim your business on ChatGPT" client campaign page: [yroc_chatgpt_campaign] on /chatgpt-business-profile/
 * (template "page-magazine", so no site header or footer). Interactive: countdown to the new year, a profile
 * mockup the visitor personalizes (business, type, city) with a before/after claiming switch, a "what you'll need"
 * checklist and a five step walkthrough. Everything runs in the browser; nothing typed is sent anywhere.
 * Facts follow OpenAI's help article "Setting up your business on ChatGPT" (re-check before editing the steps).
 * CSS and JS load only on pages with the shortcode (assets/css/campaign.css, assets/js/campaign.js).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_enqueue_scripts', function () {
	$post = is_singular() ? get_post() : null;
	if ( ! $post || ! has_shortcode( $post->post_content, 'yroc_chatgpt_campaign' ) ) {
		return;
	}
	$dir = get_theme_file_path( 'assets' );
	wp_enqueue_style( 'yroc-campaign', get_theme_file_uri( 'assets/css/campaign.css' ), array( 'yroc-main' ), YROC_VERSION . '.' . filemtime( $dir . '/css/campaign.css' ) );
	wp_enqueue_script( 'yroc-campaign', get_theme_file_uri( 'assets/js/campaign.js' ), array(), YROC_VERSION . '.' . filemtime( $dir . '/js/campaign.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
} );

function yroc_cgc_steps() {
	$hub = '<a href="https://chatgpt.com/business-hub" target="_blank" rel="noopener">chatgpt.com/business-hub</a>';
	return array(
		array( 'Open Business Hub', 'Sign in to ChatGPT on a computer and choose <b>Business Hub</b> in the sidebar, or go straight to ' . $hub . '. You don&rsquo;t need an ads account or an enterprise plan.' ),
		array( 'Find your business', 'Local businesses: search for your existing listing. Online businesses: claim your existing profile or add one. If your listing is missing, Business Hub may offer to create it, and it stays private until verification is approved. Never claim a different location to get around a missing listing.' ),
		array( 'Prove it&rsquo;s yours', 'Pick the method Business Hub offers: <b>Get code</b> by business phone (text, WhatsApp or automated call) or business email, a website domain check (DNS record, homepage tag or file, or Cloudflare), or <b>Connect Shopify</b>. If someone else runs your website, choose <b>Someone else updates it</b> and send them the instructions. Never share a code with anyone who contacts you.' ),
		array( 'Verify your identity', 'If asked, choose <b>Continue to Persona</b>, OpenAI&rsquo;s verification partner, and follow the steps. Enter your <b>Legal business name</b> exactly as registered. You can also finish this later from the Business tab. OpenAI emails you a decision; review times vary.' ),
		array( 'Complete your profile', 'Check your website, description, category and any delivery or return policies, and fix anything that&rsquo;s off. Keep the details identical to your Google Business Profile and your website. That&rsquo;s it: you&rsquo;re claimed.' ),
	);
}

function yroc_cgc_faq() {
	return array(
		array( 'Does it cost anything to claim?', 'OpenAI says you don&rsquo;t need an ads account or an enterprise agreement to claim your business, and you don&rsquo;t have to advertise or publish an agent. It hasn&rsquo;t announced any fee for claiming.' ),
		array( 'Will claiming get us recommended more?', 'Not on its own, and OpenAI is clear that claiming doesn&rsquo;t guarantee extra visibility. It makes sure ChatGPT has accurate, verified facts about you and gives you real numbers to work from. Recommendations still come from your reputation across the web, which is where our AI search work comes in.' ),
		array( 'Why would OpenAI ask for an ID?', 'To confirm a real owner or authorized person manages the profile. OpenAI uses a verification company called Persona, and some features, like editing certain details, need it.' ),
		array( 'Someone else runs our website. Can we still use the domain option?', 'Yes. Choose <b>Someone else updates it</b> in Business Hub and send the instructions to whoever manages your site. If that&rsquo;s us, just forward them and we&rsquo;ll take care of it.' ),
		array( 'What if we can&rsquo;t find our business?', 'Business Hub may offer to create it. A new business stays private until verification is approved. If you&rsquo;re stuck, reply to our email or book a call and we&rsquo;ll sort it out with you.' ),
		array( 'How long does it take?', 'Gathering what you need takes longest. The steps themselves fit in one sitting. If OpenAI reviews anything, it emails you a decision; it doesn&rsquo;t publish a set timeframe.' ),
		array( 'Does this replace our Google Business Profile?', 'No. They&rsquo;re separate, and you want both. Keep your name, address, phone, hours and description identical on each, because AI systems trust businesses whose details match everywhere.' ),
	);
}

function yroc_cgc_kses( $s ) {
	return wp_kses( $s, array( 'b' => array(), 'a' => array( 'href' => array(), 'target' => array(), 'rel' => array() ) ) );
}

add_shortcode( 'yroc_chatgpt_campaign', function () {
	$logo  = get_theme_file_uri( 'assets/img/logo-white.png' );
	$steps = yroc_cgc_steps();
	ob_start();
	?>
<div class="cgc" id="cgc">
	<div class="cgc-sky" aria-hidden="true"></div>

	<header class="cgc-top">
		<a class="cgc-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>"><img src="<?php echo esc_url( $logo ); ?>" alt="Yroc Consulting" width="148" height="45"></a>
		<span class="cgc-top__tag">A New Year guide for our clients</span>
	</header>

	<section class="cgc-hero">
		<p class="cgc-kicker"><span class="cgc-spark" aria-hidden="true"></span>Your 2027 head start</p>
		<h1>Make sure ChatGPT <span class="cgc-grad">knows your business.</span></h1>
		<p class="cgc-lead">ChatGPT now lets owners claim and verify their business, much like a Google Business Profile. You decide what it says about you, you get the verified check, and for the first time you can see how often ChatGPT recommends you.</p>
		<div class="cgc-count" data-cgc-count hidden>
			<div><b data-u="d">0</b><span>days</span></div><div><b data-u="h">0</b><span>hours</span></div><div><b data-u="m">0</b><span>minutes</span></div><div><b data-u="s">0</b><span>seconds</span></div>
			<p>until 2027. Claim yours before the countdown ends.</p>
		</div>
		<div class="cgc-ctas">
			<a class="cgc-btn" href="#try">See your profile come to life</a>
			<a class="cgc-btn cgc-btn--ghost" href="#steps">Jump to the 5 steps</a>
		</div>
	</section>

	<section class="cgc-try" id="try">
		<div class="cgc-try__copy">
			<p class="cgc-kicker">Try it</p>
			<h2>Picture your business in ChatGPT.</h2>
			<p>Type your details and flip the switch to see the difference a claimed profile makes. Nothing you type leaves this page.</p>
			<form class="cgc-form" data-cgc-form autocomplete="off" onsubmit="return false">
				<label>Business name<input name="name" maxlength="40" placeholder="Your Business"></label>
				<label>What you do<input name="type" maxlength="30" placeholder="plumber"></label>
				<label>City<input name="city" maxlength="30" placeholder="Sherman, TX"></label>
			</form>
			<div class="cgc-switch" role="radiogroup" aria-label="Profile status">
				<button type="button" role="radio" aria-checked="false" data-state="before">Before claiming</button>
				<button type="button" role="radio" aria-checked="true" data-state="after">After claiming</button>
			</div>
		</div>

		<div class="cgc-win" data-cgc-win data-state="after" aria-live="polite">
			<div class="cgc-win__bar"><i></i><i></i><i></i><span>ChatGPT</span><em>Illustration</em></div>
			<div class="cgc-chat">
				<div class="cgc-msg cgc-msg--me"><span data-q>Who&rsquo;s the best plumber in Sherman, TX?</span></div>
				<div class="cgc-msg cgc-msg--ai">
					<p data-a>Here&rsquo;s a well regarded option in <span data-f="city">Sherman, TX</span>:</p>
					<div class="cgc-prof">
						<div class="cgc-prof__head">
							<span class="cgc-prof__logo" data-f="initials">YB</span>
							<div><b><span data-f="name">Your Business</span><i class="cgc-check" title="Verified">&#10003;</i></b><small class="cgc-is-after">Verified business &middot; managed by the owner</small><small class="cgc-is-before">Unverified &middot; details pieced together from the web</small></div>
						</div>
						<dl>
							<div><dt>Website</dt><dd><span class="cgc-is-after" data-f="site">yourbusiness.com</span><span class="cgc-is-before cgc-warn">Not confirmed</span></dd></div>
							<div><dt>About</dt><dd><span class="cgc-is-after">Your <span data-f="type">plumber</span> business, described in your own words</span><span class="cgc-is-before cgc-warn">Outdated description from an old directory</span></dd></div>
							<div><dt>Details</dt><dd><span class="cgc-is-after">Category, policies and contact info set by you</span><span class="cgc-is-before cgc-warn">Some details may be wrong</span></dd></div>
						</dl>
						<div class="cgc-prof__btns cgc-is-after"><span>Visit website</span><span>Contact</span></div>
					</div>
				</div>
			</div>
			<div class="cgc-ins">
				<p>Your Business Hub insights</p>
				<div class="cgc-ins__on cgc-is-after">
					<div class="cgc-bar"><span>Mentions</span><i style="--w:82%"></i></div>
					<div class="cgc-bar"><span>Website clicks</span><i style="--w:58%"></i></div>
					<div class="cgc-bar"><span>Discovery topics</span><i style="--w:70%"></i></div>
				</div>
				<div class="cgc-ins__off cgc-is-before"><span class="cgc-lock" aria-hidden="true"></span>Locked. Claim your profile to see how often ChatGPT mentions you.</div>
			</div>
			<p class="cgc-win__cap">Illustration for explanation only. The real profile appears in ChatGPT&rsquo;s own design.</p>
		</div>
	</section>

	<section class="cgc-why">
		<div class="cgc-tile"><b>01</b><h3>Your facts, set straight</h3><p>Your website, description, category and policies come from you, verified, instead of being pieced together from around the web.</p></div>
		<div class="cgc-tile"><b>02</b><h3>Your ChatGPT numbers</h3><p>See how often ChatGPT mentions you, how many website clicks follow and the topics that lead people to you.</p></div>
		<div class="cgc-tile"><b>03</b><h3>The verified check</h3><p>A blue check tells customers, and ChatGPT, that a real owner manages the profile. OpenAI opened this on November 10, 2026.</p></div>
	</section>

	<section class="cgc-ready" id="ready">
		<p class="cgc-kicker">Before you start</p>
		<h2>Gather these and you&rsquo;re ready.</h2>
		<p class="cgc-sub">Tick them off as you go. Only the owner, or someone authorized to represent the business, can claim it.</p>
		<ul class="cgc-list" data-cgc-list>
			<li><label><input type="checkbox" value="account"><span><b>A ChatGPT account</b> you&rsquo;ll manage the profile with.</span></label></li>
			<li><label><input type="checkbox" value="proof"><span><b>One way to prove it&rsquo;s yours:</b> the business phone, business email, your website&rsquo;s domain, or your Shopify store.</span></label></li>
			<li><label><input type="checkbox" value="legal"><span><b>Your legal business name,</b> exactly as on your registration documents.</span></label></li>
			<li><label><input type="checkbox" value="id"><span><b>The owner&rsquo;s government ID,</b> in case OpenAI&rsquo;s verification partner, Persona, asks for it.</span></label></li>
		</ul>
		<div class="cgc-meter"><i data-cgc-meter></i></div>
		<p class="cgc-meter__txt" data-cgc-meter-txt>0 of 4 ready</p>
	</section>

	<section class="cgc-steps" id="steps">
		<p class="cgc-kicker">Step by step</p>
		<h2>Claim your profile in five steps.</h2>
		<div class="cgc-stepper" data-cgc-stepper>
			<ol class="cgc-dots">
				<?php foreach ( $steps as $i => $s ) : ?><li><button type="button" data-go="<?php echo (int) $i; ?>" aria-label="Step <?php echo (int) $i + 1; ?>: <?php echo esc_attr( wp_strip_all_tags( html_entity_decode( $s[0] ) ) ); ?>"><?php echo (int) $i + 1; ?></button></li><?php endforeach; ?>
			</ol>
			<?php foreach ( $steps as $i => $s ) : ?>
			<article class="cgc-step" data-step="<?php echo (int) $i; ?>"<?php echo $i ? ' hidden' : ''; ?>>
				<p class="cgc-step__n">Step <?php echo (int) $i + 1; ?> of <?php echo count( $steps ); ?></p>
				<h3><?php echo yroc_cgc_kses( $s[0] ); ?></h3>
				<p><?php echo yroc_cgc_kses( $s[1] ); ?></p>
			</article>
			<?php endforeach; ?>
			<div class="cgc-step__nav">
				<button type="button" class="cgc-btn cgc-btn--ghost" data-prev>Back</button>
				<button type="button" class="cgc-btn" data-next>Next step</button>
			</div>
		</div>
		<noscript><ol class="cgc-noscript"><?php foreach ( $steps as $s ) : ?><li><b><?php echo yroc_cgc_kses( $s[0] ); ?>.</b> <?php echo yroc_cgc_kses( $s[1] ); ?></li><?php endforeach; ?></ol></noscript>
	</section>

	<section class="cgc-help" id="help">
		<p class="cgc-kicker">We&rsquo;re here to help</p>
		<h2>Do it yourself, or do it with us.</h2>
		<div class="cgc-help__grid">
			<div class="cgc-card"><span class="cgc-card__tag">On your own</span><h3>Use the guide</h3><p>Follow the five steps above. If you get stuck at any point, reply to our email and we&rsquo;ll help you finish.</p><a href="#steps">Back to the steps</a></div>
			<div class="cgc-card cgc-card--hot"><span class="cgc-card__tag">Most popular</span><h3>A 15 minute call with us</h3><p>We walk through it together. You do the owner-only parts, like the code and the ID, we set up and check everything else, and you&rsquo;re done in one sitting.</p><a class="cgc-btn" href="<?php echo esc_url( home_url( '/book-a-strategy-call/' ) ); ?>">Book a time</a></div>
		</div>
	</section>

	<section class="cgc-faq">
		<h2>Questions, answered.</h2>
		<?php foreach ( yroc_cgc_faq() as $q ) : ?>
		<details class="yr-faq__item"><summary><?php echo yroc_cgc_kses( $q[0] ); ?></summary><p><?php echo yroc_cgc_kses( $q[1] ); ?></p></details>
		<?php endforeach; ?>
	</section>

	<section class="cgc-end">
		<p class="cgc-kicker"><span class="cgc-spark" aria-hidden="true"></span>Start 2027 verified</p>
		<h2>Your profile is waiting. <span class="cgc-grad">Claim it first.</span></h2>
		<div class="cgc-ctas"><a class="cgc-btn" href="#steps">Start the steps</a><a class="cgc-btn cgc-btn--ghost" href="<?php echo esc_url( home_url( '/book-a-strategy-call/' ) ); ?>">Book a 15 minute call</a></div>
	</section>

	<footer class="cgc-foot">
		<p><a href="<?php echo esc_url( home_url( '/' ) ); ?>">Yroc Consulting</a> &middot; <a href="tel:+19033005323">903.300.LEADS</a> &middot; Sherman, Texas</p>
		<p class="cgc-foot__fine">ChatGPT is a trademark of OpenAI. Illustrations on this page explain the feature and are not screenshots of OpenAI products. Steps reflect OpenAI&rsquo;s help center as of December 2026.</p>
	</footer>
</div>
	<?php
	return ob_get_clean();
} );
