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
				<ul class="hallofame_list">
				{foreach from=$medalData.user item=$user}
					<li class="hallofame_contributor">
						<details>
							<summary>
								<span class="hallofame_toggle fa fa-chevron-right" aria-hidden="true"></span>
								<span class="hallofame_name">
									{$user.fullName|escape}
									{if $user.mostActiveRecentPeriod}
										<span class="hallofame_star" title="{translate key='plugins.generic.langsciAdditionalFeatures.hallOfFame.mostActiveRecentPeriod'}" role="img" aria-label="{translate key='plugins.generic.langsciAdditionalFeatures.hallOfFame.mostActiveRecentPeriod'}">
											<span class="fa fa-star" aria-hidden="true"></span>
										</span>
									{/if}
								</span>
								<span class="hallofame_metrics">
									<span class="hallofame_metric" title="{translate key='plugins.generic.langsciAdditionalFeatures.hallOfFame.metricPublications'}">
										<span class="fa fa-book" aria-hidden="true"></span>
										<span class="pkp_screen_reader">{translate key="plugins.generic.langsciAdditionalFeatures.hallOfFame.metricPublications"}</span>
										{$user.numberOfSubmissions}
									</span>
									<span class="hallofame_metric" title="{translate key='plugins.generic.langsciAdditionalFeatures.hallOfFame.metricPercentile'}">
										<span class="fa fa-percent" aria-hidden="true"></span>
										<span class="pkp_screen_reader">{translate key="plugins.generic.langsciAdditionalFeatures.hallOfFame.metricPercentile"}</span>
										{$user.rankPercentile}%
									</span>
								</span>
							</summary>
							<ol class="hallofame_publications">
								{foreach from=$user.submissions item=$submission}
									<li>{$submission.name}</li>
								{/foreach}
							</ol>
						</details>
					</li>
				{/foreach}
				</ul>
			{/if}
		{/foreach}
	</section>

</div>

{include file="frontend/components/footer.tpl"}
