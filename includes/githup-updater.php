<?php

if (!defined('ABSPATH')) exit;

class MyCatering_GitHub_Updater {

    private $plugin_file;
    private $plugin_slug;
    private $version;
    private $github_repo;

    public function __construct($plugin_file, $version, $github_repo) {

        $this->plugin_file = $plugin_file;
        $this->plugin_slug = plugin_basename($plugin_file);
        $this->version = $version;
        $this->github_repo = $github_repo;

        add_filter('pre_set_site_transient_update_plugins', [$this, 'check_update']);
        add_filter('plugins_api', [$this, 'plugin_info'], 20, 3);
    }

    public function check_update($transient) {

        if (empty($transient->checked)) {
            return $transient;
        }

        $request = wp_remote_get(
            "https://api.github.com/repos/{$this->github_repo}/releases/latest",
            [
                'headers' => [
                    'Accept' => 'application/vnd.github+json'
                    'User-Agent' => 'WordPress/MyCatering'
                ]
            ]
        );

        if (is_wp_error($request)) {
            return $transient;
        }

        $response = json_decode(wp_remote_retrieve_body($request));

        if (!isset($response->tag_name)) {
            return $transient;
        }

        $latest_version = ltrim($response->tag_name, 'v');

        if (version_compare($latest_version, $this->version, '>')) {

            $plugin = new stdClass();

            $plugin->slug = dirname($this->plugin_slug);
            $plugin->plugin = $this->plugin_slug;
            $plugin->new_version = $latest_version;
            $plugin->package = $response->download_link = "https://github.com/{$this->github_repo}/releases/download/{$release->tag_name}/mycatering.zip";
            $plugin->url = $response->html_url;

            $transient->response[$this->plugin_slug] = $plugin;
        }

        return $transient;
    }

    public function plugin_info($false, $action, $response) {

        if ($action !== 'plugin_information') {
            return false;
        }

        if ($response->slug !== dirname($this->plugin_slug)) {
            return false;
        }

        $request = wp_remote_get(
            "https://api.github.com/repos/{$this->github_repo}/releases/latest"
                [
                'headers' => [
                    'Accept' => 'application/vnd.github+json'
                    'User-Agent' => 'WordPress/MyCatering'
                ]
            ]
        );

        if (is_wp_error($request)) {
            return false;
        }

        $release = json_decode(wp_remote_retrieve_body($request));

        $response = new stdClass();

        $response->name = 'MyCatering';
        $response->slug = dirname($this->plugin_slug);
        $response->version = ltrim($release->tag_name, 'v');
        $response->author = 'broom32';
        $response->homepage = $release->html_url;
        $response->download_link = $response->download_link = "https://github.com/{$this->github_repo}/releases/download/{$release->tag_name}/mycatering.zip";
        $response->sections = [
            'description' => 'Plugin de catering',
            'changelog' => $release->body
        ];

        return $response;
    }
}