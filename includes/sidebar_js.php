<script>
function openSidebar(){
    document.getElementById('dsSidebar').classList.add('open');
    document.getElementById('sidebarOverlay').classList.add('show');
}
function closeSidebar(){
    document.getElementById('dsSidebar').classList.remove('open');
    document.getElementById('sidebarOverlay').classList.remove('show');
}
// Close on ESC
document.addEventListener('keydown', function(e){ if(e.key==='Escape') closeSidebar(); });
</script>
