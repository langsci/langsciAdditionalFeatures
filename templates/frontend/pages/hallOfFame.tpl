{include file="frontend/components/header.tpl" pageTitle="plugins.generic.langsciAdditionalFeatures.hallOfFame.title"}

<div class="page page_hallofame">
	{include file="frontend/components/breadcrumbs.tpl" currentTitleKey="plugins.generic.langsciAdditionalFeatures.hallOfFame.title"}
	<h1>{translate key="plugins.generic.langsciAdditionalFeatures.hallOfFame.title"}</h1>
	<p>{translate key="plugins.generic.langsciAdditionalFeatures.hallOfFame.intro"}</p>

	{if $snapshotPending}
		<p class="hallofame_pending">{translate key="plugins.generic.langsciAdditionalFeatures.hallOfFame.pending"}</p>
	{/if}

	<section class="hallofame_role" aria-labelledby="proofreader-heading">
		<h2 id="proofreader-heading">{$proofreader.userGroupName|escape}</h2>
		{foreach from=$proofreader.userData item=$medalData key=$medalName}
			{if $medalData.user|@count}
				<h3 class="hallofame_medal hallofame_medal_{$medalName|escape}">{$medalName|capitalize}</h3>
			{/if}
			{foreach from=$medalData.user item=$user}
				<article class="hallofame_contributor">
					<h4>{$user.fullName|escape}</h4>
					<p>{$user.numberOfSubmissions}/{$user.rankPercentile}</p>
					<ol>
						{foreach from=$user.submissions item=$submission}
							<li>{$submission.name}</li>
						{/foreach}
					</ol>
				</article>
			{/foreach}
		{/foreach}
	</section>

	<section class="hallofame_role" aria-labelledby="typesetter-heading">
		<h2 id="typesetter-heading">{$typesetter.userGroupName|escape}</h2>
		{foreach from=$typesetter.userData item=$medalData key=$medalName}
			{if $medalData.user|@count}
				<h3 class="hallofame_medal hallofame_medal_{$medalName|escape}">{$medalName|capitalize}</h3>
			{/if}
			{foreach from=$medalData.user item=$user}
				<article class="hallofame_contributor">
					<h4>{$user.fullName|escape}</h4>
					<p>{$user.numberOfSubmissions}/{$user.rankPercentile}</p>
					<ol>
						{foreach from=$user.submissions item=$submission}
							<li>{$submission.name}</li>
						{/foreach}
					</ol>
				</article>
			{/foreach}
		{/foreach}
	</section>

	<section class="hallofame_medal_count">
		<h2>{translate key="plugins.generic.langsciAdditionalFeatures.hallOfFame.medalCount"}</h2>
		<ol>
			{foreach from=$medalCount item=$entry}
				<li>{$entry.name|escape}: {$entry.numberOfgold} gold, {$entry.numberOfsilver} silver, {$entry.numberOfbronze} bronze, {$entry.numberOfseries} series, {$entry.numberOfrecent} recent</li>
			{/foreach}
		</ol>
	</section>
</div>

{include file="frontend/components/footer.tpl"}
