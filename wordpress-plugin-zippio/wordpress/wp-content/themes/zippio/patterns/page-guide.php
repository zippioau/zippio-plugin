<?php
/**
 * Title: Setup guide page
 * Slug: zippio/page-guide
 * Categories: zippio
 * Post Types: page
 */
?>
<!-- wp:paragraph -->
<p>Everything you need to set up Zippio and use it every day. Most people are live in about 15 minutes. Rather not do it yourself? <a href="<?php echo esc_url( home_url( '/#pricing' ) ); ?>">We'll install it for you.</a></p>
<!-- /wp:paragraph -->

<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li><a href="#getting-started">1. Getting started</a></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><a href="#settings">2. Setup and settings</a></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><a href="#what-it-looks-like">3. What it looks like</a></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><a href="#day-to-day">4. Day-to-day use</a></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><a href="#troubleshooting">5. Fixing common problems</a></li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->

<!-- wp:heading {"anchor":"getting-started"} -->
<h2 id="getting-started" class="wp-block-heading">1. Getting started</h2>
<!-- /wp:heading -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">What you need</h3>
<!-- /wp:heading -->

<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li>A WordPress website running WordPress 6.7.2 or newer and PHP 8.2 or newer. Not sure? Your web host can tell you.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>A ServiceM8 account, and permission to log in to it.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>About 15 minutes.</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Step 1: Start your free trial</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Choose monthly or yearly on our <a href="<?php echo esc_url( home_url( '/#pricing' ) ); ?>">pricing section</a> and start your 7-day free trial. A card or PayPal account is needed, and you won't be charged until the trial ends. You'll get an email with your licence key and a link to download the plugin.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Step 2: Install the plugin</h3>
<!-- /wp:heading -->

<!-- wp:list {"ordered":true} -->
<ol class="wp-block-list"><!-- wp:list-item -->
<li>In your WordPress dashboard, go to <strong>Plugins &gt; Add New Plugin &gt; Upload Plugin</strong>.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Choose the Zippio zip file you downloaded, click <strong>Install Now</strong>, then <strong>Activate</strong>.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>When asked, paste in your licence key. Zippio checks it and connects your website.</li>
<!-- /wp:list-item --></ol>
<!-- /wp:list -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Step 3: Follow the setup wizard</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>The setup wizard opens straight after you activate your licence. It walks you through 11 short steps, and you can skip any step and come back to it later:</p>
<!-- /wp:paragraph -->

<!-- wp:list {"ordered":true} -->
<ol class="wp-block-list"><!-- wp:list-item -->
<li>Welcome</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Create your first form</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Address suggestions</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Google reCAPTCHA (spam protection)</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Email delivery</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Form email notifications (the email you get)</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Customer email (the confirmation your customer gets)</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Connect ServiceM8</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>ServiceM8 form mapping (which answers go where in the job)</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Form appearance</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Setup complete</li>
<!-- /wp:list-item --></ol>
<!-- /wp:list -->

<!-- wp:paragraph -->
<p>On the last step, click once to publish a "Get a Quote" page with your form on it, or copy the shortcode to put the form on any page you like.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"anchor":"settings"} -->
<h2 id="settings" class="wp-block-heading">2. Setup and settings</h2>
<!-- /wp:heading -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Connect ServiceM8</h3>
<!-- /wp:heading -->

<!-- wp:list {"ordered":true} -->
<ol class="wp-block-list"><!-- wp:list-item -->
<li>Go to <strong>Zippio &gt; Settings &gt; Connection</strong> and click <strong>Connect to ServiceM8</strong>.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Log in to your own ServiceM8 account and approve Zippio's access.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>You're sent back to your website, which now shows <strong>Connected to ServiceM8</strong>.</li>
<!-- /wp:list-item --></ol>
<!-- /wp:list -->

<!-- wp:paragraph -->
<p>We never see your ServiceM8 password. Zippio asks only for the permissions it needs: to read your staff, job categories, clients and jobs, to add clients, jobs and job contacts, to book the quote visit in your schedule, and to attach files to the job. You can click <strong>Disconnect</strong> at any time.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Build your form</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Go to <strong>Zippio &gt; Forms</strong> and open your form. On the <strong>Form fields</strong> tab, click <strong>Add Field</strong> to add what you need: name, email, phone, mobile, address, a dropdown of job types, date and time for the quote visit, a message box and file uploads (for photos). For each field you can set the label, placeholder text and whether it's required.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Choose your quote times</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Add a <strong>Date</strong> field and a <strong>Time</strong> field to your form. On the date field, tick the days of the week you do quotes (<strong>Enabled Days of Week</strong>). On the time field, list the times customers can choose (<strong>Time Options</strong>), for example 3pm, 4pm and 5pm. Customers can only pick from the days and times you set.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Send enquiries into ServiceM8</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>On the form's <strong>ServiceM8</strong> tab:</p>
<!-- /wp:paragraph -->

<!-- wp:list {"ordered":true} -->
<ol class="wp-block-list"><!-- wp:list-item -->
<li>Turn on <strong>Enable Sending to ServiceM8</strong>.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Match your form's fields to the job: first name, last name, email, phone, mobile and job address.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Write the <strong>Job Description</strong> using your form's answers. Each field has a variable you can put in the template, for example the job type and the customer's message.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Optionally fill in <strong>Work Completed</strong> the same way.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Click <strong>Load Categories</strong> and pick the <strong>Job Category</strong>.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Click <strong>Load Staffs</strong> and pick the <strong>Staff</strong> member who does the quote visits.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Match the <strong>Job Date</strong> and <strong>Job Time</strong> to your date and time fields, so the visit is booked straight into that person's schedule.</li>
<!-- /wp:list-item --></ol>
<!-- /wp:list -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Emails</h3>
<!-- /wp:heading -->

<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li><strong>Form email notifications:</strong> on the form's <strong>Email</strong> tab, turn on <strong>Enable Sending to Email</strong> and set the subject and message for the email you get with each enquiry. Set where it goes under <strong>Zippio &gt; Settings &gt; Email delivery</strong>.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><strong>Customer confirmation:</strong> on the <strong>Customer Email</strong> tab, turn on <strong>Enable Sending to Customer</strong> and write the "thanks, we've got your enquiry" email your customer gets straight away.</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Address suggestions and spam protection</h3>
<!-- /wp:heading -->

<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li><strong>Address suggestions:</strong> under <strong>Zippio &gt; Settings &gt; Address Autocomplete</strong>, turn on <strong>Enable address autocomplete</strong>. Customers then pick their address from Google as they type, so every job has a correct address. There's no Google key to set up: it's included in your subscription.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><strong>Google reCAPTCHA:</strong> under <strong>Zippio &gt; Settings &gt; Google reCAPTCHA</strong>, add your reCAPTCHA keys to stop spam bots. The keys are free from Google's reCAPTCHA website.</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Make it look like your website</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>On the form's <strong>Appearance</strong> tab, pick a ready-made look (Minimal, Modern or Classic), then change the colours, font, borders and buttons to suit your site. The live preview shows every change as you make it. The form uses your website's own font unless you choose another. For anything else, there's an <strong>Additional CSS</strong> box.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Put the form on your website</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Every form has a shortcode, shown on the form and on <strong>Zippio &gt; Forms</strong>, for example <code>[zippio-form id="1"]</code>. Paste it into any page or post. Or use the one-click "Get a Quote" page at the end of the setup wizard.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"anchor":"what-it-looks-like"} -->
<h2 id="what-it-looks-like" class="wp-block-heading">3. What it looks like</h2>
<!-- /wp:heading -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">On your website</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Your customer sees your form on your own website, styled to match. They fill in their details, pick their address from the suggestions, choose a quote day and time from the ones you set, add photos if you allow it, and click send. They see a thank-you message straight away and get your confirmation email.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">In ServiceM8</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Within seconds, a new job appears in ServiceM8:</p>
<!-- /wp:paragraph -->

<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li><strong>Status:</strong> Quote.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><strong>Client:</strong> matched to an existing client with the same name, or created as a new one.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><strong>Job contact:</strong> the customer's name, email, phone and mobile.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><strong>Job address:</strong> the address they picked.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><strong>Job description</strong> and <strong>Work Completed:</strong> written from their answers using your template.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><strong>Job category:</strong> the one you chose.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><strong>Quote visit:</strong> booked in the schedule for the staff member you chose, at the day and time the customer picked (1 hour).</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><strong>Attachments:</strong> any photos or files the customer uploaded.</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">In your inbox</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>You get an email with every enquiry (if turned on), and the customer gets your confirmation email.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"anchor":"day-to-day"} -->
<h2 id="day-to-day" class="wp-block-heading">4. Day-to-day use</h2>
<!-- /wp:heading -->

<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li><strong>New enquiries:</strong> there's nothing to do. Each one arrives in ServiceM8 as a Quote job, booked in, ready for you to look at, call and quote. No copying, no pasting.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><strong>Moving a quote visit:</strong> reschedule it in ServiceM8 as you normally would.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><strong>Changing your quote times:</strong> edit the date and time fields on your form at any time. The change shows on your website straight away.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><strong>More forms:</strong> make as many forms as you like, for example one per service or per page, each with its own ServiceM8 settings.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><strong>If ServiceM8 is briefly down:</strong> Zippio holds the enquiry and keeps retrying, so nothing is lost.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><strong>Your subscription:</strong> manage your plan, card, invoices and cancellation from the <strong>Account</strong> page in the Zippio plugin. If you cancel, Zippio keeps working until the end of the period you've paid for.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><strong>A second website:</strong> each website needs its own licence.</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->

<!-- wp:heading {"anchor":"troubleshooting"} -->
<h2 id="troubleshooting" class="wp-block-heading">5. Fixing common problems</h2>
<!-- /wp:heading -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Enquiries aren't showing up in ServiceM8</h3>
<!-- /wp:heading -->

<!-- wp:list {"ordered":true} -->
<ol class="wp-block-list"><!-- wp:list-item -->
<li>Check <strong>Zippio &gt; Settings &gt; Connection</strong> says <strong>Connected to ServiceM8</strong>. If it says the connection was lost, click <strong>Reconnect</strong>.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Check <strong>Enable Sending to ServiceM8</strong> is on, on the form's ServiceM8 tab.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Check your trial or subscription is active. Zippio stops sending to ServiceM8 if it isn't.</li>
<!-- /wp:list-item --></ol>
<!-- /wp:list -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Address suggestions don't appear</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Check <strong>Enable address autocomplete</strong> is on and your subscription is active. Without an active subscription, the address box works as a normal text box.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Emails aren't arriving</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Check your spam folder first. Then check the address under <strong>Zippio &gt; Settings &gt; Email delivery</strong>. Many web hosts don't send email reliably, so if emails still don't arrive, use your email provider's SMTP settings there.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">"Your website is too old"</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Zippio needs WordPress 6.7.2 or newer and PHP 8.2 or newer. Your web host can usually update PHP for you in a few clicks.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Still stuck?</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Email <a href="mailto:support@zippio.com.au">support@zippio.com.au</a>, or <a href="<?php echo esc_url( home_url( '/#pricing' ) ); ?>">book a professional install</a> and we'll finish it for you. If you're mid-trial, we add 7 days so you don't lose any.</p>
<!-- /wp:paragraph -->
