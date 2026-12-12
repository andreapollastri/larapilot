/* What is Larapilot? The main explainer (home page). */
boot({
  scenes: [
    { d: 5.4, draw(t) {
      brandMark(640, 240, 2.3, { p: P(t, .2, 1.1, E.lin) });
      heading('Meet Larapilot.', 640, 430, t, 1.0, { size: 90 });
      text('AI writes the code. Larapilot keeps it on spec.', 640, 500, { font: F.hand(44), align: 'center', c: C.ink2, p: P(t, 1.9, 3.0, E.lin) });
      sparkle(450, 190, 1, { p: P(t, 1.4, 1.8) }); sparkle(830, 300, .8, { p: P(t, 1.6, 2.0) });
    } },
    { d: 8.2, draw(t) {
      person(200, 260, 1.05, { p: P(t, .1, .6), laptop: true, hair: 'short', shirt: C.lime, mood: t > 4.4 ? 'worried' : 'happy' });
      bubble(260, 90, 290, 80, { p: P(t, .6, 1.1), tail: [250, 210], text: '“build me bookings”', size: 32 });
      robot(640, 320, .9, { p: P(t, 1.4, 1.9), talk: t > 2 && t < 4.6 });
      for (let i = 0; i < 7; i++) doc(820 + (i % 4) * 95, 120 + Math.floor(i / 4) * 150 + (i % 2) * 20, 80, 110, { p: P(t, 2.2 + i * .2, 2.5 + i * .2), lines: 3 });
      text('is it done? is it right? which branch?', 1000, 470, { font: F.hand(34), align: 'center', p: P(t, 4.0, 4.8, E.lin) });
      caption('Agents are fast. A prompt is not a process.', t, 1.0, 8.2, { hl: 'A prompt is not a process.' });
    } },
    { d: 10.0, draw(t) {
      const steps = [['PRD', '/larapilot-inception'], ['stories', '/larapilot-spec'], ['a plan', '/larapilot-plan'], ['code + tests', '/larapilot-implement'], ['proven, approved', 'larapilot:verify'], ['release', '/larapilot-ship']];
      const cx = 640, cy = 300, R = 210;
      steps.forEach(([l, c], i) => {
        const a = -Math.PI / 2 + i * Math.PI * 2 / steps.length, x = cx + Math.cos(a) * R * 1.45, y = cy + Math.sin(a) * R;
        chip(x, y, l, { p: P(t, .4 + i * .7, .8 + i * .7), align: 'center', size: 24, fill: i === 5 ? C.lime : C.card });
        text(c, x, y + 38, { font: F.mono(15), align: 'center', c: C.muted, p: P(t, .7 + i * .7, 1.2 + i * .7, E.lin) });
        const a2 = a + Math.PI * 2 / steps.length;
        arrow(cx + Math.cos(a + .25) * R * 1.45, cy + Math.sin(a + .25) * R, cx + Math.cos(a2 - .25) * R * 1.45, cy + Math.sin(a2 - .25) * R, { p: P(t, .8 + i * .7, 1.2 + i * .7), bend: .15 });
      });
      text('.larapilot/', cx, cy + 10, { font: F.mono(30, 700), align: 'center', p: P(t, 4.8, 5.4, E.lin) });
      text('every step is a file', cx, cy + 50, { font: F.hand(32), align: 'center', c: C.ink2, p: P(t, 5.2, 5.9, E.lin) });
      caption('One loop, from an idea to a release, and every step is a file.', t, 1.0, 10.0, { hl: 'every step is a file.', size: 31 });
    } },
    { d: 9.0, draw(t) {
      doc(80, 100, 420, 430, { p: P(t, .1, .6), title: 'US-006 · Waitlist', lines: 0 });
      text('TL;DR — a full class offers a waitlist', 100, 175, { font: F.hand(28), p: P(t, .6, 1.2, E.lin) });
      shape(SH.rect(100, 200, 380, 110, 8, 3), { p: P(t, 1.0, 1.4), fill: C.paper2, w: 2.2, dx: 0, dy: 0 });
      text('[ Book ]  [ Join waitlist ]', 290, 262, { font: F.mono(18, 700), align: 'center', p: P(t, 1.3, 1.8, E.lin) });
      const ac = ['AC-1 books a free spot', 'AC-2 offers the waitlist', 'AC-3 promotes the first'];
      ac.forEach((l, i) => { text(l, 140, 360 + i * 44, { font: F.mono(17), p: P(t, 1.8 + i * .3, 2.2 + i * .3, E.lin) }); check(115, 352 + i * 44, .55, { p: P(t, 4.4 + i * .5, 4.7 + i * .5) }); });
      terminal(560, 130, 650, 250, { p: P(t, 2.4, 2.9), size: 17, title: 'tests', chars: typed(t, 3.0, 30) + (t > 4.4 ? (t - 4.4) * 40 : 0), lines: [
        { c: 'php artisan larapilot:verify US-006' }, { o: 'AC-1  it books a free spot', ok: 1 }, { o: 'AC-2  it offers the waitlist', ok: 1 }, { o: 'AC-3  it promotes the first', ok: 1 }, { o: 'every criterion proven → REVIEW', col: C.limeB } ] });
      text('a story your client, your PM and your agent read the same way', 880, 450, { font: F.hand(28), align: 'center', c: C.ink2, p: P(t, 5.8, 6.8, E.lin) });
      caption('Done means proven: each test names the criterion it proves.', t, 1.0, 9.0, { hl: 'Done means proven:', size: 31 });
    } },
    { d: 8.4, draw(t) {
      branch(160, 300, 1.6, {});
      text('one branch per story', 160, 440, { font: F.hand(32), align: 'center', p: P(t, .4, 1.0, E.lin) });
      browser(340, 110, 460, 320, { p: P(t, .6, 1.2), url: 'your-app.test/larapilot', img: '/docs/img/dashboard/board.webp', bar: 34 });
      text('a board, a Gantt, a roadmap for the client', 570, 480, { font: F.hand(30), align: 'center', p: P(t, 1.6, 2.4, E.lin) });
      person(1020, 230, .8, { p: P(t, 2.6, 3.1), hair: 'bun', shirt: C.amber, mood: 'happy' });
      bubble(900, 60, 260, 76, { p: P(t, 3.4, 3.9), tail: [1000, 150], text: 'Approved.', size: 34 });
      stamp(1030, 470, 'YOU DECIDE', { p: P(t, 4.4, 4.9), size: 26 });
      caption('The agent proposes. You approve what ships.', t, 1.0, 8.4, { hl: 'You approve what ships.' });
    } },
    { d: 6.2, draw(t) { endCard(t, 'Give your agent a process.', 'an open-source Laravel package · everything in your repository', { size: 56, ul: 'a process.' }); } },
  ],
}, ['/docs/img/dashboard/board.webp']);
