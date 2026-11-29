<div id="hallOfFame">
	<h1>{translate key="plugins.generic.langsciAdditionalFeatures.hallOfFame.title"}</h1>
	<p>{translate key="plugins.generic.langsciAdditionalFeatures.hallOfFame.intro"}</p>

	{if $snapshotPending}
		<p>{translate key="plugins.generic.langsciAdditionalFeatures.hallOfFame.pending"}</p>
	{/if}

	{foreach from=$proofreader.userData item=$medalData key=$medalName}
		<h2>{$medalName|capitalize} {$proofreader.userGroupName}s</h2>
		{foreach from=$medalData.user item=$user}
			<article>
				<strong>{$user.fullName|escape}</strong>
				<span>{$user.numberOfSubmissions}/{$user.rankPercentile}</span>
				<ol>
					{foreach from=$user.submissions item=$submission}
						<li>{$submission.name}</li>
					{/foreach}
				</ol>
			</article>
		{/foreach}
	{/foreach}

	<h2>{$typesetter.userGroupName}</h2>
	{foreach from=$typesetter.userData item=$medalData key=$medalName}
		<h3>{$medalName|capitalize}</h3>
		{foreach from=$medalData.user item=$user}
			<article>
				<strong>{$user.fullName|escape}</strong>
				<span>{$user.numberOfSubmissions}/{$user.rankPercentile}</span>
				<ol>
					{foreach from=$user.submissions item=$submission}
						<li>{$submission.name}</li>
					{/foreach}
				</ol>
			</article>
		{/foreach}
	{/foreach}

	<h2>{translate key="plugins.generic.langsciAdditionalFeatures.hallOfFame.medalCount"}</h2>
	<ol>
		{foreach from=$medalCount item=$entry}
			<li>{$entry.name|escape}: {$entry.numberOfgold} gold, {$entry.numberOfsilver} silver, {$entry.numberOfbronze} bronze, {$entry.numberOfseries} series, {$entry.numberOfrecent} recent</li>
		{/foreach}
	</ol>
</div>
