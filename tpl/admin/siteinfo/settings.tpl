{include file="elib:admin/admin_header.tpl"}


<div class="cms-actions mb-4 mt-4">
  <a class="btn btn-sm btn-primary" href="http://{$WEB_ROOT}{$PUBLIC_DIR}/admin/settings/cache">Cache</a>
</div>

{if isset($errors) and sizeof($errors)}
    <div class="alert alert-warning alert-dismissible fade show" role="alert">
        <strong>Error</strong>
        {foreach from=$errors item=e}
            <p>{$e|escape}</p>
        {/foreach}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
{/if}

<h2 class="mb-4">SEO Settings</h2>

{if $is_unscoped_admin}
<form method="get" action="http://{$WEB_ROOT}{$PUBLIC_DIR}/admin/settings" class="row g-3 align-items-end mb-4">
    <div class="col-md-6 col-lg-4">
        <label for="vendor_id" class="form-label">Scope</label>
        <select name="vendor_id" id="vendor_id" class="form-select" onchange="this.form.submit()">
            <option value="0"{if !$vendor_id} selected="selected"{/if}>Platform (global)</option>
            {foreach from=$vendors item=v}
                <option value="{$v.id}"{if $vendor_id == $v.id} selected="selected"{/if}>
                    {if $v.display_name}{$v.display_name|escape}{else}{$v.name|escape}{/if}
                </option>
            {/foreach}
        </select>
    </div>
</form>
<p class="form-text mb-4">
    Vendor-scoped values override global for that storefront. Leave a field blank to fall back to platform.
</p>
{/if}

<form action="" method="post">
    {if $is_unscoped_admin}
        <input type="hidden" name="vendor_id" value="{$vendor_id|escape}" />
    {/if}
    {foreach from=$settings_available item=name}
      <div class="mb-3">
          <label class="form-label" for="{$name}">{$name}:</label>

          {if preg_match('/description/', $name)}
            <textarea name="{$name}" class="form-control raw" id="{$name}" rows="3">{$settings->$name|escape}</textarea>
          {else}
            <input name="{$name}" type="text" class="form-control" id="{$name}" value="{$settings->$name|escape}">
          {/if}
      </div>
    {/foreach}

    <div class="mb-3">
        <button type="submit" name="save" class="btn btn-primary">Save</button>
        <button type="submit" name="cancel" class="btn btn-outline-secondary">Cancel</button>
    </div>
</form>

<p>&nbsp;</p>

{include file="elib:admin/admin_footer.tpl"}
