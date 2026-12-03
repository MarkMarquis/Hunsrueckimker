{extends file="admin/layout.tpl"}
{block name=title}Passwort zurücksetzen{/block}
{block name=content}
<div class="card card--auth">
    <h1>Passwort zurücksetzen</h1>
    {if !$active}
        <p>Diese Seite ist zurzeit nicht aktiv.</p>
        <p class="muted small">So aktivieren Sie sie: Legen Sie auf dem Server im Ordner <code>data/</code>
            die Datei <code>passwort-reset.txt</code> an und schreiben Sie einen selbst gewählten Code
            mit mindestens 12 Zeichen hinein. Laden Sie danach diese Seite neu.</p>
    {else}
        <p class="muted">Geben Sie den Code aus der Datei <code>data/passwort-reset.txt</code> und ein neues Passwort ein.</p>
        {include file="admin/_errors.tpl"}
        <form method="post" action="reset.php">
            <input type="hidden" name="csrf_token" value="{$csrf_token}">
            <label class="field">Code
                <input type="password" name="code" required autocomplete="off" autofocus>
            </label>
            <label class="field">Benutzername
                <input type="text" name="username" value="{$username}" required autocomplete="username">
            </label>
            <label class="field">Neues Passwort <small>(mind. 10 Zeichen)</small>
                <input type="password" name="password" required minlength="10" autocomplete="new-password">
            </label>
            <label class="field">Neues Passwort wiederholen
                <input type="password" name="password_confirm" required minlength="10" autocomplete="new-password">
            </label>
            <button class="btn btn-primary btn-block" type="submit">Passwort speichern</button>
        </form>
    {/if}
    <p class="muted small"><a href="index.php?page=login">&larr; Zur Anmeldung</a></p>
</div>
{/block}
