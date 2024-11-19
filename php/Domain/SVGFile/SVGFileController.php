<?php

namespace MapSVG;

class SVGFileController extends Controller
{

	/**
	 * Forces generated SVG file download in the browser
	 * @param $request
	 *
	 * @return array|string[]
	 * @throws \Exception
	 */
	public static function download($request)
	{
		$file_path = MAPSVG_UPLOADS_DIR . DIRECTORY_SEPARATOR . "mapsvg.svg";
		$response = file_exists($file_path) ? wp_remote_get($file_path) : false;

		if ($response && !is_wp_error($response)) {
			$content = wp_remote_retrieve_body($response);
			header('Content-type: image/svg+xml');
			header("Content-Disposition: attachment; filename=mapsvg.svg");
			// This is raw SVG file content so we're not using sanitizing functions here
			echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			die();
		} else {
			echo wp_json_encode($response);
			die();
		}
	}

	/**
	 * Uploads an SVG file.
	 * @param $request
	 * @return \WP_REST_Response
	 */
	public static function create($request)
	{
		$files = $request->get_file_params();
		$filesRepo = new SVGFileRepository();
		$file = new SVGFile($files['file']);
		$file = $filesRepo->create($file);
		return self::render(array('file' => array(
			'name' => $file->name,
			'relativeUrl' => $file->relativeUrl,
			'pathShort' => $file->pathShort,
			'serverPath' => $file->serverPath
		)));
	}

	/**
	 * Updates an SVG file
	 * @param $request
	 *
	 * @return \WP_REST_Response
	 * @throws \Exception
	 */
	public static function update($request)
	{
		$files = $request->get_file_params();
		$filesRepo = new SVGFileRepository();
		$file = new SVGFile($files['file']);
		$filesRepo->save($file);
		static::updateLastChanged($file);

		return self::render(array('status' => 'OK'));
	}

	/**
	 * Copies an SVG file
	 * @param $request
	 *
	 * @return \WP_REST_Response
	 * @throws \Exception
	 */
	public static function copy($request)
	{
		$filesRepo = new SVGFileRepository();
		$file = new SVGFile(["relativeUrl" => $request['file']['path']]);
		$newFile = $filesRepo->copy($file);
		return self::render(array('file' => $newFile));
	}

	/**
	 * Updates "lastChanged" timestamp for all maps created from the provided SVG file.
	 * @param SVGFile $file
	 * @param $updateTitles
	 */
	private static function updateLastChanged($file, $updateTitles = null)
	{
		$mapsRepo = RepositoryFactory::get("map");
		$query = new Query(array('filters' => array('svgFilePath' => $file->relativeUrl)));
		$maps = $mapsRepo->find($query);

		foreach ($maps["items"] as $map) {
			/** @var $map Map */
			$map->update(array('svgFileLastChanged' => $file->lastChanged()));
			$mapsRepo->updateFromSvg($map, $updateTitles);
		}
	}

	/**
	 * Updates "lastChanged" timestamp for all maps created from the provided SVG file.
	 * @param $request
	 *
	 * @return \WP_REST_Response
	 */
	public static function reload($request)
	{
		$file = new SVGFile($request['file']);
		$updateTitles = $request['updateTitles'] === 'true';
		static::updateLastChanged($file, $updateTitles);
		return self::render(array('file' => $file));
	}
}
