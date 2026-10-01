<?php
////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
// Создание резервной копии
////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
	$hostname = 'localhost';
	$username = 'root';
	$password = '';
	$dbname = 'messenger_db';

	// Получаем текущий день недели
	$dayOfWeek = date('l');
	$backupDir = 'chat_backups/';

	$backupFilePath = $backupDir . 'backup-' . $dayOfWeek . '.sql';

	// Проверка существования файла
	if (file_exists($backupFilePath)) {
		$fileModTime = filemtime($backupFilePath);
		if ((time() - $fileModTime) >= 86400) {
			$shouldBackup = true;
		} else {
			$shouldBackup = false;
		}
	} else {
		$shouldBackup = true;
	}

	if ($shouldBackup) {
		// Экранирование пути файла
		$dumpPath = escapeshellarg('C:\xampp\mysql\bin\mysqldump');
		// Формируем команду для mysqldump
		$command = "$dumpPath -h $hostname -u $username $dbname > $backupFilePath";
		exec($command);
		echo($command);
	}
////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
?>