/* Larapilot: Friday release, and the gate that stops it until you decide. */
const S = (n) => '/docs/img/dashboard/' + n + '.webp';
boot({
  scenes: [
    { d: 4.6, draw(t) {
      titleCard(t, 'Security · ownership', 'Friday release. Is it safe?', { sub: 'the questions Larapilot asks before anything ships', ul: 'Is it safe?', size: 68 });
    } },
    { d: 8.6, draw(t) {
      const map = screen(50, 70, 740, 490, { p: P(t, .1, .5), img: S('security'), url: 'fernway.test/larapilot/security', focus: [.5, .4, 1.55], k: P(t, .8, 1.9) });
      if (t > 2.2) { const [x, y] = map(.42, .395); ring(x, y, 260, 40, { p: P(t, 2.2, 2.9), c: C.red }); }
      note(850, 130, 370, 110, ['2 high findings from', 'Hackly, no decision yet'], { p: P(t, 2.8, 3.3), rot: .03, fill: C.redSoft });
      note(860, 300, 350, 110, ['a release is stopped', 'until someone decides'], { p: P(t, 3.8, 4.3), rot: -.03 });
      caption('The ship gate reads the scanner — and stops the release.', t, .9, 8.6, { hl: 'stops the release.' });
    } },
    { d: 8.4, draw(t) {
      const map = screen(50, 70, 740, 490, { p: P(t, .1, .5), img: S('sbom'), url: 'fernway.test/larapilot/sbom', focus: [.5, .36, 1.5], k: P(t, .8, 1.9) });
      if (t > 2.2) { const [x, y] = map(.7, .53); ring(x, y, 90, 50, { p: P(t, 2.2, 2.9), c: C.red }); }
      note(850, 130, 370, 110, ['138 packages checked', 'against OSV.dev'], { p: P(t, 2.6, 3.1), rot: .03 });
      note(860, 300, 350, 110, ['PHP, Laravel, Node:', 'still in support?'], { p: P(t, 3.6, 4.1), rot: -.03, fill: C.limeSoft });
      note(850, 450, 370, 90, ['+ Checkpoint and Boogle'], { p: P(t, 4.6, 5.1), rot: .02, fill: C.cyanSoft });
      caption('Every dependency, every runtime, every error in production.', t, .9, 8.4, { hl: 'every error in production.', size: 31 });
    } },
    { d: 8.0, draw(t) {
      person(180, 250, 1.0, { p: P(t, .1, .6), hair: 'bun', shirt: C.pink, mood: 'happy', glasses: true });
      const ch = [['fix it', 'the story goes back to the backlog', C.limeSoft], ['waive it', 'with a reason, on the record', C.amberSoft]];
      ch.forEach(([h, s, f], i) => { card(400 + i * 420, 150, 380, 170, { p: P(t, .8 + i * .5, 1.2 + i * .5), title: h, sub: s, fill: f }); });
      bricks(620, 360, 150, 200, { p: P(t, 2.4, 3.0), doors: [{ y: 400, h: 110, label: t > 4.6 ? 'ship' : '', closed: t < 4.6 }] });
      check(820, 450, 1, { p: P(t, 4.6, 5.0) });
      caption('Fix it or waive it with a reason. Then the gate opens.', t, .9, 8.0, { hl: 'Then the gate opens.' });
    } },
    { d: 8.6, draw(t) {
      const map = screen(50, 70, 740, 490, { p: P(t, .1, .5), img: S('anonymization'), url: 'fernway.test/larapilot/anonymization', focus: [.55, .45, 1.5], k: P(t, .8, 1.9) });
      if (t > 2.2) { const [x, y] = map(.72, .52); ring(x, y, 220, 70, { p: P(t, 2.2, 2.9), c: C.limeInk }); }
      const it = ['secrets named, never printed', 'production data anonymized', 'specs in .larapilot/, not a SaaS', 'nothing irreversible without your yes'];
      it.forEach((l, i) => { check(840, 170 + i * 80, .7, { p: P(t, 2.6 + i * .4, 2.9 + i * .4) }); text(l, 870, 182 + i * 80, { font: F.hand(31), p: P(t, 2.7 + i * .4, 3.3 + i * .4, E.lin) }); });
      caption('The agent never sees a password — and production data comes anonymized.', t, .9, 8.6, { hl: 'never sees a password', size: 29 });
    } },
    { d: 5.6, draw(t) { endCard(t, 'Your process. Your repository. Your yes.', 'open source · MIT · works with Checkpoint, Hackly and Boogle', { size: 48, ul: 'Your yes.' }); } },
  ],
}, [S('security'), S('sbom'), S('anonymization')]);
