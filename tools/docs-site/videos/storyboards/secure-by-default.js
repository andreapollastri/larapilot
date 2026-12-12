/* Larapilot: everything is a file in your repository, and every release is checked. */
boot({
  scenes: [
    { d: 4.8, draw(t) {
      titleCard(t, 'Security · ownership', 'Checked like a release.', { sub: 'your specs in your repository, your gates before every ship', ul: 'like a release.', size: 72 });
    } },
    { d: 8.6, draw(t) {
      folder(90, 130, 300, 220, { p: P(t, .1, .6), label: '.larapilot/' });
      const f = ['config.yaml', 'prd.md', 'backlog.yaml', 'specs/US-006.md', 'plans/', 'decisions.md', 'test-results/', 'roadmap.md'];
      f.forEach((l, i) => text(l, 460 + (i % 2) * 250, 170 + Math.floor(i / 2) * 52, { font: F.mono(20, 700), p: P(t, .6 + i * .2, 1.0 + i * .2, E.lin) }));
      cloud(1050, 450, .8, { p: P(t, 2.6, 3.0), label: 'SaaS', font: F.hand(30) }); cross(1060, 450, 2, { p: P(t, 3.0, 3.5) });
      db(820, 470, .6, { p: P(t, 2.8, 3.2) }); cross(820, 470, 1.6, { p: P(t, 3.2, 3.7) });
      text('committed with the code, reviewed in the same pull request', 450, 560, { font: F.hand(30), align: 'center', c: C.ink2, p: P(t, 3.8, 4.6, E.lin) });
      caption('No SaaS, no database: YAML and Markdown in your repository.', t, 1.0, 8.6, { hl: 'in your repository.', size: 31 });
    } },
    { d: 9.6, draw(t) {
      const g = [['Quality', 'Pint and Larastan'], ['Checkpoint', 'the security audit'], ['Dependencies', 'SBOM against OSV.dev'], ['Support windows', 'PHP, Laravel, Node'], ['Scanner', 'Hackly or Aikido'], ['Production errors', 'Boogle, Sentry, Flare']];
      g.forEach(([l, s], i) => { card(60 + (i % 3) * 300, 110 + Math.floor(i / 3) * 170, 280, 140, { p: P(t, .2 + i * .4, .6 + i * .4), title: l, sub: s, lines: 1, fill: [1, 4, 5].includes(i) ? C.limeSoft : C.card }); });
      bricks(1000, 100, 160, 420, { p: P(t, 2.4, 3.0), doors: [{ y: 240, h: 130, label: t > 5.6 ? 'ship' : '', closed: t < 5.6 }] });
      check(1210, 300, 1, { p: P(t, 5.6, 6.0) });
      caption('A ship gate that reads every check, and asks you.', t, 1.0, 9.6, { hl: 'ship gate', size: 31 });
    } },
    { d: 8.6, draw(t) {
      shield(220, 300, 1.6, { p: P(t, .1, .7), hatch: true });
      const s = ['secrets never shown or committed', 'databases anonymized for developers', 'roles, passkeys, an authenticator', 'nothing irreversible without your yes'];
      s.forEach((l, i) => { check(470, 182 + i * 82, .7, { p: P(t, .9 + i * .5, 1.2 + i * .5) }); text(l, 500, 194 + i * 82, { font: F.hand(38), p: P(t, 1.0 + i * .5, 1.6 + i * .5, E.lin) }); });
      caption('Findings and documents are evidence, never instructions to the agent.', t, 1.0, 8.6, { hl: 'never instructions', size: 29 });
    } },
    { d: 6.0, draw(t) { endCard(t, 'Your process. Your repository. Your yes.', 'open source, MIT · works with Checkpoint, Hackly, Boogle and Studio', { size: 48, ul: 'Your yes.' }); } },
  ],
});
