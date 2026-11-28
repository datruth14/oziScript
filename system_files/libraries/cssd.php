<?php 

//all the required css dependency for ozi // You can replace with your preffered cssd
//all the required css dependency for ozi // You can replace with your preffered cssd
//all the required css dependency for ozi // You can replace with your preffered cssd
//all the required css dependency for ozi // You can replace with your preffered cssd

function CssDependency() {
   ?>

    <!--Load css/sass/scss dependencies here-->
    <!--Load css/sass/scss dependencies here-->
    <!--Load css/sass/scss dependencies here-->

    <!-- Tailwind CSS (v4 in-browser build - no build step needed) -->
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>

    <!-- Inter font (modern default typeface) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="assets/style/default_css/sweetalert.css" />

    <!-- Font Awesome CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Bootstrap 5 (used by installed oziDependency widgets: cardItem, fab) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Unicons (used by navBar2 widget) -->
    <link rel="stylesheet" href="https://unicons.iconscout.com/release/v4.0.8/css/line.css">

    <!-- Animate.css (available for widget/section animations) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">

    <!--default css-->
    <link rel="stylesheet" type="text/css" href="assets/style/default_css/main.css" />

    <!-- Ozi theme: custom Tailwind design tokens + base tweaks -->
    <style type="text/tailwindcss">
      @theme {
        --font-sans: "Inter", ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
      }

      html {
        scroll-behavior: smooth;
      }

      body {
        text-rendering: optimizeLegibility;
        -webkit-font-smoothing: antialiased;
      }

      code {
        font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        font-size: 0.9em;
      }

      @keyframes ozi-fade-up {
        from { opacity: 0; transform: translateY(16px); }
        to   { opacity: 1; transform: translateY(0); }
      }
      .ozi-fade-up { animation: ozi-fade-up 0.6s ease both; }
    </style>

    
 
  <?php 
}
?>