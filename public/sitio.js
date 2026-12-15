function reveal() {
  const panel = document.getElementById(location.hash.slice(1));
  if (panel?.matches('details.case')) panel.open = true;
}
addEventListener('hashchange',reveal);
reveal();
