<?php
class VF_Search extends Plugin {

	private $host;
	private $feeds = [];

	function about() {
		return array(1.0,
			"Show searches as feeds",
			"fox",
			false);
	}

	function init($host) {
		$this->host = $host;

		$searches = explode("\n", $this->host->get($this, "searches", ""));

		foreach ($searches as $line) {
			list ($caption, $query) = explode(",", $line, 2);

			if ($caption && $query)
				array_push($this->feeds,
					[$host->add_feed(-1, $caption, 'search', $this), $query]
				);
		}

		$host->add_hook($host::HOOK_PREFS_TAB, $this);
	}

	function get_unread($feed_id) {
		return 0;
	}

	function get_total($feed_id) {
		return 0;
	}

	function get_headlines($feed_id, $options) {
		$search = array_reduce($this->feeds,
			function ($carry, $feed) use ($feed_id) {
				if ($feed_id == $feed[0])
					return $feed[1];
				else
					return $carry;
			}
		);

		$params = array(
			"feed" => -4,
			"limit" => $options["limit"],
			"view_mode" => $this->get_unread(-1) > 0 ? "adaptive" : "all_articles",
			"override_order" => $options['override_order'],
			"offset" => $options["offset"],
			"filter" => $options["filter"],
			"since_id" => $options["since_id"],
			"include_children" => $options["include_children"],
			"search" => $search,
			"override_vfeed" => "ttrss_feeds.title AS feed_title,"
		);

		$qfh_ret = Feeds::queryFeedHeadlines($params);
		$qfh_ret[1] = "Search results: $search";

		return $qfh_ret;
	}

	function hook_prefs_tab($args) {
		if ($args != "prefFeeds") return;

		$searches = $this->host->get($this, "searches", "");

		print "<div dojoType='dijit.layout.AccordionPane'
			title=\"<i class='material-icons'>search</i> Show searches as feeds (vf_search)\">";

		print "<form dojoType='dijit.form.Form'>";

		print "<script type='dojo/method' event='onSubmit' args='evt'>
			evt.preventDefault();
			if (this.validate()) {
				console.log(dojo.objectToQuery(this.getValues()));
				new Ajax.Request('backend.php', {
					parameters: dojo.objectToQuery(this.getValues()),
					onComplete: function(transport) {
						Notify.info(transport.responseText);
					}
				});
			}
			</script>";

		print \Controls\hidden_tag("op", "pluginhandler");
		print \Controls\hidden_tag("method", "save");
		print \Controls\hidden_tag("plugin", "vf_search");

		print_notice("One line per generated feed. Use the following format for each line: <b>feed title,search query</b>");

		print "<fieldset>";
		print "<textarea dojoType='dijit.form.SimpleTextarea' rows='4' name='searches'>$searches</textarea>";
		print "</fieldset>";

		print_button("submit", "Save", "class='alt-primary'");

		print "</form>";

		print "</div>";
	}

	function save() {
		$searches = $_POST["searches"];

		$this->host->set($this, "searches", $searches);

		echo "Data saved";
	}

	function api_version() {
		return 2;
	}

}
