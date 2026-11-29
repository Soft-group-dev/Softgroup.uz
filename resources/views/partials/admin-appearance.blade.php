@if (($appearance ?? 'dark') === 'system')
    <script>
        document.documentElement.classList.toggle('dark', window.matchMedia('(prefers-color-scheme: dark)').matches);
    </script>
@endif
<style>
    html { background-color: #f9f7fc; }
    html.dark { background-color: #0d0c11; }
</style>
