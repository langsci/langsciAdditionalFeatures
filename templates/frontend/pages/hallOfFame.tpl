{* Temporary example data: comment out this block to restore the snapshot. *}
{if $hallOfFameExampleData|default:true}
	{assign var=snapshotPending value=false}
	{assign var=settingRecency value=12}
	{assign var=proofreader value=[
		'userGroupName' => 'Proofreaders',
		'maxAchievements' => 4,
		'userData' => [
			'gold' => ['user' => [
				[
					'fullName' => 'Alex Example',
					'mostActiveRecentPeriod' => true,
					'numberOfSubmissions' => 4,
					'rankPercentile' => 100,
					'submissions' => [
						['name' => 'Example book one'],
						['name' => 'Example book two'],
						['name' => 'Example book three'],
						['name' => 'Example book four']
					]
				],
				[
					'fullName' => 'Bailey Example',
					'mostActiveRecentPeriod' => false,
					'numberOfSubmissions' => 3,
					'rankPercentile' => 75,
					'submissions' => [
						['name' => 'Example book one'],
						['name' => 'Example book two'],
						['name' => 'Example book three']
					]
				]
			]],
			'silver' => ['user' => [
				[
					'fullName' => 'Casey Example',
					'mostActiveRecentPeriod' => false,
					'numberOfSubmissions' => 2,
					'rankPercentile' => 50,
					'submissions' => [
						['name' => 'Example book one'],
						['name' => 'Example book two']
					]
				]
			]],
			'bronze' => ['user' => [
				[
					'fullName' => 'Drew Example',
					'mostActiveRecentPeriod' => false,
					'numberOfSubmissions' => 1,
					'rankPercentile' => 25,
					'submissions' => [
						['name' => 'Example book one']
					]
				]
			]]
		]
	]}
{/if}
{* End temporary example data. *}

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
				<ul class="hallofame_list hallofame_list_{$medalName|escape}">
				{foreach from=$medalData.user item=$user}
					<li class="hallofame_contributor">
						<details>
							<summary>
								<span class="hallofame_toggle fa fa-chevron-right" aria-hidden="true"></span>
								<span class="hallofame_contributor_info">
									<span class="hallofame_name">
										{$user.fullName|escape}
										{if $user.mostActiveRecentPeriod}
											{if $settingRecency == 1}
												{capture assign=starLabel}{translate key="plugins.generic.langsciAdditionalFeatures.hallOfFame.mostActiveRecentPeriodOne"}{/capture}
											{else}
												{capture assign=starLabel}{translate key="plugins.generic.langsciAdditionalFeatures.hallOfFame.mostActiveRecentPeriod" months=$settingRecency}{/capture}
											{/if}
											<span class="hallofame_star" title="{$starLabel|escape}" role="img" aria-label="{$starLabel|escape}">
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
									<span class="hallofame_bar" aria-hidden="true" style="width: {if $proofreader.maxAchievements > 0}{$user.numberOfSubmissions / $proofreader.maxAchievements * 100}{else}0{/if}%"></span>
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
