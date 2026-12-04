<fieldset class="col" style="border:0;padding:0">
    <legend class="lbl">Website look (applies to every visitor)</legend>
    @foreach (\App\Support\Site::THEMES as $key => $desc)
        <label class="card row" style="cursor:pointer">
            <input type="radio" name="theme" value="{{ $key }}" {{ $theme === $key ? 'checked' : '' }}>
            <span><span class="b up">{{ ucfirst($key) }}</span><br><span class="small muted">{{ explode(': ', $desc)[1] }}</span></span>
        </label>
    @endforeach
</fieldset>
