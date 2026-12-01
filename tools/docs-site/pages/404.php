<?php

return [
    'path' => '/404.html',
    'title' => 'Page not found',
    'description' => 'This page is not on larapilot.web.ap.it. The docs, the use cases, and the getting-started guide are one click away.',
    'layout' => 'plain',
    'index' => false,
    'body' => function () { ?>
<section class="hero" style="min-height:62vh">
  <div class="wrap hero-in">
    <p class="hand" style="font-size:2rem;transform:rotate(-3deg)">404 — the robot looked everywhere</p>
    <h1 style="font-size:clamp(2.6rem,6vw,4.6rem)">This page is not <span class="mark">on spec</span>.</h1>
    <p class="lede">The page you were looking for moved or never existed. The site was rebuilt for 6.0: an old link to a section now leads to its own page.</p>
    <div class="hero-cta">
      <a class="btn btn-primary" href="/docs/">Read the docs <?= icon('arrow') ?></a>
      <a class="btn btn-ghost" href="/">Home</a>
      <button type="button" class="btn btn-ghost" data-search><?= icon('search') ?> Search</button>
    </div>
  </div>
</section>
<?php },
];
