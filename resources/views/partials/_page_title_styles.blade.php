    /* Shared page title + subtitle (.emails-show-title / .emails-head-sub). Include inside a <style> block. */
    /* Page title with the job / school name directly under it: the same look as the franchise dashboard's
       "Resource Centre" title + subtitle (text-2xl h3, weight 700 as typography.scss sets for h3, #212529; 0.875rem #7A8699 line, 0.25rem gap).
       !important so the older proofing stylesheets cannot change the weight or colour. */
    .emails-show-title h3 {
        margin: 0 !important;
        font-size: 1.5rem !important;
        line-height: 2rem !important;
        font-weight: 700 !important; /* typography.scss gives every h3 700; the page only loads Montserrat 400, so it shows as the browser's medium-looking faux bold, like the dashboard */
        color: #212529 !important;
    }
    .emails-show-title .emails-head-sub {
        margin: 0.25rem 0 0 !important;
        font-size: 0.875rem !important;
        line-height: 1.25rem !important;
        font-weight: 400 !important;
        color: #7A8699 !important;
    }
